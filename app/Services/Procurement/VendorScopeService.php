<?php

namespace App\Services\Procurement;

use App\Helpers\FirestoreHelper;
use App\Models\VendorUsers;
use Illuminate\Support\Facades\Auth;

/**
 * Resolves the vendor store ("vendorId") the currently authenticated panel
 * user belongs to, and answers the employee permission question server-side.
 *
 * Identity chain (same as the panel's JS):
 *   Laravel Auth::id() -> vendor_users.uuid -> Firestore users/{uuid}
 *   owner:    users/{uuid}.vendorID  (fallback: vendors where author == uuid)
 *   employee: users/{uuid}.vendorID
 *
 * MULTI-STORE: an owner may own several `vendors` documents (ownership is
 * `vendors.author`). `users/{uuid}.vendorID` is only the PRIMARY / active
 * store pointer, so where a single store id is semantically required we take
 * that pointer first and otherwise fall back deterministically to the owner's
 * oldest store (then title, then id) — never an arbitrary `docs[0]`.
 * Callers that already know which store they mean (e.g. a `?store=` URL) can
 * pass it explicitly to vendorId()/setVendorId().
 *
 * Everything is resolved once per request and cached in statics.
 */
class VendorScopeService
{
    /** Employee permission titles guarding panel modules. */
    public const PROCUREMENT_PERMISSION = 'Manage Procurement';
    public const STORE_INFORMATION_PERMISSION = "Restaurant Information's";

    protected static bool $resolved = false;
    protected static ?string $uuid = null;
    protected static ?string $vendorId = null;
    protected static array $userDoc = [];
    protected static ?array $employeeRole = null;
    protected static bool $employeeRoleResolved = false;

    public static function uuid(): ?string
    {
        static::resolve();

        return static::$uuid;
    }

    /**
     * The store this request is scoped to.
     *
     * @param  string|null  $explicit  Optional store id chosen by the caller
     *                                 (e.g. the panel's `?store=` parameter).
     *                                 When given it wins over anything else,
     *                                 so a multi-store owner can act on a
     *                                 specific store instead of the primary one.
     */
    public static function vendorId(?string $explicit = null): ?string
    {
        if ($explicit !== null && $explicit !== '') {
            static::resolve();
            static::$vendorId = $explicit;

            return static::$vendorId;
        }

        static::resolve();

        return static::$vendorId;
    }

    /**
     * Force the scope onto a specific store for the rest of the request.
     * Complement of vendorId($explicit) for callers that resolve the id first.
     */
    public static function setVendorId(?string $storeId): void
    {
        if ($storeId !== null && $storeId !== '') {
            static::$vendorId = $storeId;
        }
    }

    /** Firestore users/{uuid} document (role, vendorID, employeePermissionId, ...). */
    public static function userDoc(): array
    {
        static::resolve();

        return static::$userDoc;
    }

    public static function isEmployee(): bool
    {
        return (static::userDoc()['role'] ?? null) === 'employee';
    }

    /**
     * Owners can manage procurement when they are linked to a store; employees
     * need the "Manage Procurement" permission on their assigned role — the
     * same Firestore vendor_employee_roles document the sidebar uses.
     */
    public static function canManageProcurement(): bool
    {
        return static::canManage(self::PROCUREMENT_PERMISSION);
    }

    /**
     * Shared module gate: any owner with a store may manage everything the
     * panel exposes; employees need the given permission title active on the
     * role assigned in the employee-roles collection.
     *
     * NOTE: store CREATION must work with zero stores, so callers that allow
     * the first store check `isEmployee()` themselves instead of requiring
     * canManage() up front (see StoreController).
     */
    public static function canManage(string $title): bool
    {
        if (! static::vendorId()) {
            return false;
        }

        if (! static::isEmployee()) {
            return true;
        }

        $permissionId = static::userDoc()['employeePermissionId'] ?? null;
        if (! $permissionId) {
            return false;
        }

        if (! static::$employeeRoleResolved) {
            static::$employeeRoleResolved = true;
            // This panel writes vendor_employee_roles (role create/edit/delete),
            // so it is cached far more briefly than read-only settings: a
            // permission change must reach the server almost immediately. The
            // per-request memo still collapses repeated checks within one page.
            static::$employeeRole = FirestoreHelper::getDocumentCached(
                'vendor_employee_roles/' . $permissionId,
                (int) config('firebase.permission_cache_ttl', 10)
            ) ?: [];
        }

        $role = static::$employeeRole;
        if (empty($role) || empty($role['isEnable'])) {
            return false;
        }

        foreach (($role['permissions'] ?? []) as $permission) {
            if (($permission['title'] ?? null) === $title && ! empty($permission['isActive'])) {
                return true;
            }
        }

        return false;
    }

    /** Reset the per-request cache (used by tests). */
    public static function flush(): void
    {
        static::$resolved = false;
        static::$uuid = null;
        static::$vendorId = null;
        static::$userDoc = [];
        static::$employeeRole = null;
        static::$employeeRoleResolved = false;
    }

    protected static function resolve(): void
    {
        if (static::$resolved) {
            return;
        }
        static::$resolved = true;

        if (! Auth::check()) {
            return;
        }

        $uuid = VendorUsers::where('user_id', Auth::id())->value('uuid');
        if (! $uuid) {
            return;
        }
        static::$uuid = $uuid;

        // Same document the shared view composer already needs — read it through
        // the cached getter so composer and scope resolve share one round trip.
        $userDoc = FirestoreHelper::getDocumentCached('users/' . $uuid);
        static::$userDoc = is_array($userDoc) ? $userDoc : [];

        $vendorId = static::$userDoc['vendorID'] ?? null;

        if (empty($vendorId) && (static::$userDoc['role'] ?? null) !== 'employee') {
            // Older owner accounts (and owners whose primary pointer was
            // cleared) may not carry vendorID — fall back to the vendors
            // collection (author == uuid), same as the panel's JS. With
            // several stores the choice must be stable, so order by
            // createdAt -> title -> id instead of trusting Firestore's
            // natural order (which is what a bare docs[0] used to do).
            $vendorId = static::firstStoreOf($uuid);
        }

        static::$vendorId = $vendorId ? (string) $vendorId : null;
    }

    /**
     * Deterministic "first store" for an owner: oldest `createdAt` first,
     * then title, then document id. Documents without createdAt sort last
     * so legacy stores are not silently dropped from the ordering.
     */
    protected static function firstStoreOf(string $uuid): ?string
    {
        // Every store the owner has (bounded read: one page is plenty for the
        // "which store is primary" question).
        $vendors = FirestoreHelper::queryCollectionWithIds('vendors', 'author', '==', $uuid, 50);

        if (! is_array($vendors) || $vendors === []) {
            return null;
        }

        usort($vendors, function (array $a, array $b): int {
            $aData = is_array($a['data'] ?? null) ? $a['data'] : [];
            $bData = is_array($b['data'] ?? null) ? $b['data'] : [];

            $aCreated = $aData['createdAt'] ?? null;
            $bCreated = $bData['createdAt'] ?? null;
            $aSeconds = is_array($aCreated) ? ($aCreated['seconds'] ?? null) : $aCreated;
            $bSeconds = is_array($bCreated) ? ($bCreated['seconds'] ?? null) : $bCreated;

            if ($aSeconds !== $bSeconds) {
                // Missing createdAt (legacy docs) sorts last.
                if ($aSeconds === null) {
                    return 1;
                }
                if ($bSeconds === null) {
                    return -1;
                }

                return $aSeconds <=> $bSeconds;
            }

            $byTitle = strcasecmp((string) ($aData['title'] ?? ''), (string) ($bData['title'] ?? ''));

            return $byTitle !== 0 ? $byTitle : strcmp((string) ($a['id'] ?? ''), (string) ($b['id'] ?? ''));
        });

        $first = $vendors[0];

        return isset($first['id']) && $first['id'] !== '' ? (string) $first['id'] : null;
    }
}
