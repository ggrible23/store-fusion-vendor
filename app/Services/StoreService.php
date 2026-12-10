<?php

namespace App\Services;

use App\Helpers\FirestoreHelper;
use App\Services\Procurement\VendorScopeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Store capacity for multi-store vendors.
 *
 * Stores live in Firestore (`vendors`, ownership = `author`), and the Admin
 * controls how many a vendor may own via
 * `settings/store_settings.max_stores_per_vendor` (fallback DEFAULT_LIMIT = 5
 * when nothing is configured). The limit is read fresh on every attempt, so
 * Admin changes apply immediately without vendors touching existing stores.
 *
 * PRECEDENCE (highest first) — every step clamps to MIN_LIMIT..MAX_LIMIT:
 *   1. users/{author}.maxStoresAllowed        (per-vendor Admin override)
 *   2. settings/store_settings.max_stores_per_vendor (global Admin value)
 *   3. StoreService::DEFAULT_LIMIT (5)
 *
 * The count+create pair runs under a MySQL named lock keyed by the owning
 * author, so two simultaneous "create store" requests can never both pass the
 * count check and exceed the limit.
 */
class StoreService
{
    /** Firestore settings document holding the Admin-configured cap. */
    public const SETTING_DOC = 'settings/store_settings';

    /** Field name inside the settings document. */
    public const SETTING_FIELD = 'max_stores_per_vendor';

    /** Per-vendor override on the vendor's Firestore user document. */
    public const VENDOR_LIMIT_FIELD = 'maxStoresAllowed';

    /**
     * Cap used when NO configured value exists (missing/invalid settings doc
     * and no per-vendor override). Multi-store is the platform default, so a
     * fresh vendor may own several stores without any Admin action.
     */
    public const DEFAULT_LIMIT = 5;

    /** Hard floor — an Admin-configured value can never go below one store. */
    public const MIN_LIMIT = 1;

    /** Sanity ceiling so a typo can never lock every vendor out forever. */
    public const MAX_LIMIT = 100;

    /** Seconds reserve() waits for the per-author lock (mutable for tests). */
    public static int $lockTimeout = 10;

    /**
     * Admin-configured maximum stores per vendor (the GLOBAL fallback value).
     * Missing/invalid document → DEFAULT_LIMIT (5).
     */
    public static function maxStores(): int
    {
        try {
            $doc = FirestoreHelper::getDocument(self::SETTING_DOC);
        } catch (\Throwable) {
            $doc = null;
        }

        $value = is_array($doc) ? ($doc[self::SETTING_FIELD] ?? null) : null;

        return self::clamp($value);
    }

    /**
     * Per-vendor maximum: the vendor profile's own
     * `users/{author}.maxStoresAllowed` (set by the Admin on the Vendor
     * Profile → Stores tab) wins; otherwise the global
     * `settings/store_settings.max_stores_per_vendor` fallback applies;
     * otherwise DEFAULT_LIMIT (5). Every step clamps to MIN_LIMIT..MAX_LIMIT.
     */
    public static function maxStoresFor(string $author): int
    {
        if ($author !== '') {
            try {
                $userDoc = FirestoreHelper::getDocument('users/' . $author);
            } catch (\Throwable) {
                $userDoc = null;
            }

            if (is_array($userDoc) && array_key_exists(self::VENDOR_LIMIT_FIELD, $userDoc)) {
                $perVendor = self::clamp($userDoc[self::VENDOR_LIMIT_FIELD]);
                // An explicitly stored value always wins (even if it somehow
                // clamps), so only fall through when the field is unusable.
                if (is_numeric($userDoc[self::VENDOR_LIMIT_FIELD])) {
                    return $perVendor;
                }
            }
        }

        return self::maxStores();
    }

    /**
     * Positive-integer clamp shared by every path (MIN_LIMIT .. MAX_LIMIT).
     * A missing/unusable value falls back to DEFAULT_LIMIT (5) rather than
     * silently downgrading the platform back to one store per vendor.
     */
    protected static function clamp(mixed $value): int
    {
        if (! is_numeric($value)) {
            return self::DEFAULT_LIMIT;
        }

        return max(self::MIN_LIMIT, min(self::MAX_LIMIT, (int) $value));
    }

    /**
     * The owning vendor's author uid — mirrors the stores page's
     * resolveOwnerAuthor(): owners create stores under their own uuid,
     * employees under the author of the store they work at.
     */
    public function resolveAuthor(): ?string
    {
        $uuid = VendorScopeService::uuid();
        if (! $uuid) {
            return null;
        }

        $role = VendorScopeService::userDoc()['role'] ?? null;
        if ($role !== 'employee') {
            return $uuid;
        }

        $storeId = VendorScopeService::vendorId();
        if (! $storeId) {
            return null;
        }

        try {
            $store = FirestoreHelper::getDocument('vendors/' . $storeId);
        } catch (\Throwable) {
            $store = null;
        }

        return is_array($store) && ! empty($store['author']) ? (string) $store['author'] : null;
    }

    /**
     * Reserve a slot for a new store: count under the per-author lock, then
     * create the skeleton document (which IS the reservation — Firestore has
     * no insert-if-absent we can race on).
     *
     * @return array{ok:bool, code?:string, store_id?:string, current?:int, limit?:int}
     */
    public function reserve(string $author): array
    {
        $lockName = 'store_create:' . $author;
        $locked = DB::selectOne('SELECT GET_LOCK(?, ?) AS acquired', [$lockName, static::$lockTimeout]);
        if ((int) ($locked->acquired ?? 0) !== 1) {
            return ['ok' => false, 'code' => 'lock_timeout'];
        }

        try {
            $limit = self::maxStoresFor($author);
            $current = $this->countStores($author, $limit + 1);

            if ($current >= $limit) {
                return ['ok' => false, 'code' => 'limit_reached', 'current' => $current, 'limit' => $limit];
            }

            $id = $this->makeStoreId();

            try {
                // REST `?documentId=` is a CREATE: if the id somehow existed,
                // Firestore answers 409 — it can never overwrite another store.
                $created = app(FirebaseService::class)->createDoc('vendors', $id, [
                    'id'         => $id,
                    'author'     => $author,
                    'reststatus' => false,
                    'hidephotos' => false,
                    'createdAt'  => now(),
                ]);

                if ($created !== $id) {
                    throw new \RuntimeException('Store create returned an unexpected id.');
                }
            } catch (\Throwable $e) {
                logger()->error('store create failed', ['error' => $e->getMessage()]);

                return ['ok' => false, 'code' => 'create_failed'];
            }

            return ['ok' => true, 'store_id' => $id, 'current' => $current + 1, 'limit' => $limit];
        } finally {
            DB::select('SELECT RELEASE_LOCK(?)', [$lockName]);
        }
    }

    /**
     * Store count for an author, capped at $cap so an over-limit account
     * still only pays for one bounded read (we only need the boundary).
     */
    protected function countStores(string $author, int $cap): int
    {
        $docs = app(FirebaseService::class)->query(
            'vendors',
            [['author', 'EQUAL', $author]],
            max(1, $cap)
        );

        return count($docs);
    }

    /** A fresh20-char id, verified unused so createDoc can never overwrite. */
    protected function makeStoreId(): string
    {
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $id = Str::random(20);
            if (app(FirebaseService::class)->getDoc('vendors/' . $id) === null) {
                return $id;
            }
        }

        throw new \RuntimeException('Could not allocate a store id.');
    }
}
