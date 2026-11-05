<?php

namespace App\Services;

use Google\Auth\Credentials\ServiceAccountCredentials;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Server-side Firestore REST client (authenticated with a service account).
 *
 * Ported from quicklist-web. Used SERVER-SIDE ONLY — e.g. to read payment
 * gateway SECRETS from `settings/payment` (which the browser must NOT be able to
 * read) and to write verified order/transaction documents.
 *
 * Talks to the Firestore REST API directly with a service-account OAuth token
 * (avoids the heavy google/cloud-firestore gRPC dependency). Requires the
 * `google/auth` package and a service-account JSON credentials file — see
 * ensureCredentials() for auto-provisioning.
 *
 * Env:
 *   FIREBASE_PROJECT_ID   – the Firebase project id
 *   FIREBASE_PROJECT_DB   – Firestore database name (default "(default)")
 *   FIREBASE_APIKEY       – web API key (used only to fetch the SA download url)
 *   FIREBASE_CREDENTIALS  – path to the service-account json (default
 *                           storage/app/firebase/credentials.json)
 */
class FirebaseService
{
    protected string $base;
    protected string $project;
    protected string $db;

    public function __construct()
    {
        $this->project = (string) env('FIREBASE_PROJECT_ID');
        $this->db = (string) env('FIREBASE_PROJECT_DB', '(default)');
        $this->base = "https://firestore.googleapis.com/v1/projects/{$this->project}/databases/{$this->db}/documents";
    }

    /** Is this path a usable Google service-account key file? */
    public static function isServiceAccountFile(string $path): bool
    {
        $body = @file_get_contents($path);
        if (! $body) return false;
        $j = json_decode($body, true);
        return is_array($j)
            && ($j['type'] ?? '') === 'service_account'
            && ! empty($j['private_key'])
            && ! empty($j['client_email']);
    }

    protected function token(): string
    {
        return Cache::remember('fs_rest_token', 3000, function () {
            $credsPath = base_path(env('FIREBASE_CREDENTIALS', 'storage/app/firebase/credentials.json'));
            $this->ensureCredentials($credsPath);
            try {
                $creds = new ServiceAccountCredentials('https://www.googleapis.com/auth/datastore', $credsPath);
                $token = $creds->fetchAuthToken();
            } catch (\Throwable $e) {
                $token = [];
            }
            if (empty($token['access_token'])) {
                // The key file is present but cannot mint a token (corrupt, empty
                // or revoked). Remove it so the next request re-provisions a fresh
                // one instead of failing forever, and let the retry happen then.
                if (is_file($credsPath)) @unlink($credsPath);
                Cache::forget('fs_creds_failed');
                throw new RuntimeException('Could not obtain Firestore access token.');
            }
            return $token['access_token'];
        });
    }

    /**
     * Auto-provision the service-account file if it's missing, so no manual
     * server upload is needed: the admin uploads the SA JSON to Firebase Storage
     * and records its download URL at settings/notificationSettings (field
     * `serviceJson`); we read that (public REST read with the web API key),
     * download + validate the JSON, and cache it locally. Best-effort.
     */
    public function ensureCredentials(?string $path = null): bool
    {
        $path = $path ?: base_path(env('FIREBASE_CREDENTIALS', 'storage/app/firebase/credentials.json'));
        // A file that exists but is not a usable service account is worse than no
        // file at all: it used to short-circuit provisioning forever. Drop it.
        if (is_file($path)) {
            if (self::isServiceAccountFile($path)) return true;
            @unlink($path);
        }
        if (Cache::get('fs_creds_failed')) return false;

        $ok = false;
        try {
            $apiKey = env('FIREBASE_APIKEY');
            if ($apiKey && $this->project) {
                // This panel stores the service-account URL at
                // settings/notification_setting; foodie-web (where this class came
                // from) uses settings/notificationSettings. Try both so the file
                // auto-provisions on any deployment.
                $saUrl = null;
                foreach (['notification_setting', 'notificationSettings'] as $settingsDoc) {
                    $docUrl = "https://firestore.googleapis.com/v1/projects/{$this->project}/databases/{$this->db}/documents/settings/{$settingsDoc}";
                    $res = Http::timeout(10)->get($docUrl, ['key' => $apiKey]);
                    $saUrl = $res->ok() ? $res->json('fields.serviceJson.stringValue') : null;
                    if ($saUrl) break;
                }
                if ($saUrl) {
                    $json = Http::timeout(15)->get($saUrl);
                    $body = $json->ok() ? $json->body() : '';
                    $decoded = $body ? json_decode($body, true) : null;
                    if ($decoded && ($decoded['type'] ?? '') === 'service_account') {
                        if (! is_dir(dirname($path))) @mkdir(dirname($path), 0755, true);
                        if (@file_put_contents($path, $body) !== false) { @chmod($path, 0644); $ok = true; }
                    }
                }
            }
        } catch (\Throwable $e) { $ok = false; }

        if (! $ok) Cache::put('fs_creds_failed', true, 60);
        return $ok;
    }

    /** Read a document: getDoc('settings/payment') → assoc array or null. */
    public function getDoc(string $path): ?array
    {
        $res = Http::withToken($this->token())->get("{$this->base}/{$path}");
        if (! $res->ok()) return null;

        return $this->decodeFields($res->json('fields') ?? []);
    }

    /**
     * Read many documents in PARALLEL. $paths is [key => 'collection/id'];
     * returns [key => assoc array|null]. Turns N sequential round-trips into one
     * concurrent batch (e.g. the payments config reading every gateway's doc).
     */
    public function getDocs(array $paths): array
    {
        if (! $paths) return [];
        $token = $this->token();
        $base = $this->base;

        // Batched read (one round-trip for every gateway). Http::pool needs
        // curl_multi, which some hosts disable — fall back to sequential reads
        // rather than reporting "no gateways configured".
        $responses = [];
        try {
            $responses = Http::pool(function ($pool) use ($paths, $token, $base) {
                $reqs = [];
                foreach ($paths as $key => $path) {
                    $reqs[] = $pool->as((string) $key)->withToken($token)->get("{$base}/{$path}");
                }
                return $reqs;
            });
        } catch (\Throwable $e) {
            $responses = [];
        }
        $usable = false;
        foreach ($responses as $r) {
            if ($r && ! ($r instanceof \Throwable)) { $usable = true; break; }
        }
        if (! $usable) {
            $responses = [];
            $lastError = null;
            foreach ($paths as $key => $path) {
                try {
                    $responses[(string) $key] = Http::timeout(15)->withToken($token)->get("{$base}/{$path}");
                } catch (\Throwable $e) {
                    $lastError = $e;
                    $responses[(string) $key] = $e;
                }
            }
            if ($lastError && ! array_filter($responses, fn ($r) => $r && ! ($r instanceof \Throwable))) {
                throw $lastError;
            }
        }

        $out = [];
        $firstError = null;
        $anyResponse = false;
        foreach ($paths as $key => $path) {
            $res = $responses[(string) $key] ?? null;
            if ($res instanceof \Throwable) {
                $firstError = $firstError ?: $res;
                $out[$key] = null;
                continue;
            }
            if ($res) {
                $anyResponse = true;
                // A 403/404 from Firestore is a real configuration problem, not
                // "document absent" — remember it so the caller can report it.
                if (! $res->ok() && ! $firstError && in_array($res->status(), [401, 403, 404], true)) {
                    $firstError = new RuntimeException('Firestore HTTP ' . $res->status());
                }
            }
            $out[$key] = ($res && ! ($res instanceof \Throwable) && $res->ok())
                ? $this->decodeFields($res->json('fields') ?? [])
                : null;
        }

        // Every request failed at the transport level → the host cannot reach
        // Firestore at all; that must surface rather than look like empty data.
        if (! $anyResponse && $firstError) {
            throw $firstError instanceof \Throwable ? $firstError : new RuntimeException('Firestore unreachable');
        }
        if ($firstError instanceof RuntimeException && ! array_filter($out)) {
            throw $firstError;
        }

        return $out;
    }

    /** List a collection's documents (each with '_id'). */
    public function listDocs(string $collection, int $pageSize = 100): array
    {
        $res = Http::withToken($this->token())->get("{$this->base}/{$collection}", ['pageSize' => $pageSize]);
        if (! $res->ok()) return [];

        $out = [];
        foreach ($res->json('documents') ?? [] as $docItem) {
            $d = $this->decodeFields($docItem['fields'] ?? []);
            $d['_id'] = substr($docItem['name'], strrpos($docItem['name'], '/') + 1);
            $out[] = $d;
        }

        return $out;
    }

    /**
     * Run a structured query. $filters is a list of [fieldPath, op, value] ANDed
     * together (op e.g. 'EQUAL'). Returns matched docs (each with '_id').
     */
    public function query(string $collection, array $filters = [], int $limit = 100): array
    {
        $fieldFilters = [];
        foreach ($filters as [$field, $op, $value]) {
            $fieldFilters[] = ['fieldFilter' => [
                'field' => ['fieldPath' => $field],
                'op' => $op,
                'value' => $this->encodeValue($value),
            ]];
        }
        $structured = ['from' => [['collectionId' => $collection]], 'limit' => $limit];
        if (count($fieldFilters) === 1) $structured['where'] = $fieldFilters[0];
        elseif (count($fieldFilters) > 1) $structured['where'] = ['compositeFilter' => ['op' => 'AND', 'filters' => $fieldFilters]];

        $res = Http::withToken($this->token())->post("{$this->base}:runQuery", ['structuredQuery' => $structured]);
        if (! $res->ok()) return [];

        $out = [];
        foreach ($res->json() ?? [] as $row) {
            if (empty($row['document'])) continue;
            $d = $this->decodeFields($row['document']['fields'] ?? []);
            $d['_id'] = substr($row['document']['name'], strrpos($row['document']['name'], '/') + 1);
            $out[] = $d;
        }
        return $out;
    }

    /** Create a document (auto id when $id is null). Returns the new doc id. */
    public function createDoc(string $collection, ?string $id, array $data): string
    {
        $url = "{$this->base}/{$collection}" . ($id ? "?documentId={$id}" : '');
        $res = Http::withToken($this->token())->post($url, ['fields' => $this->encodeFields($data)]);
        if (! $res->ok()) {
            throw new RuntimeException('Firestore create failed: ' . $res->body());
        }
        $name = $res->json('name') ?? '';

        return substr($name, strrpos($name, '/') + 1);
    }

    /** Merge-update given fields on a document. */
    public function patchDoc(string $path, array $data): void
    {
        $mask = implode('&', array_map(fn ($f) => 'updateMask.fieldPaths=' . urlencode($f), array_keys($data)));
        $res = Http::withToken($this->token())->patch("{$this->base}/{$path}?{$mask}", [
            'fields' => $this->encodeFields($data),
        ]);
        if (! $res->ok()) {
            throw new RuntimeException('Firestore patch failed: ' . $res->body());
        }
    }

    /* ── value (de)serialisation ────────────────────────────────────────── */

    protected function decodeFields(array $fields): array
    {
        $out = [];
        foreach ($fields as $k => $v) $out[$k] = $this->decodeValue($v);

        return $out;
    }

    protected function decodeValue(array $v)
    {
        return match (array_key_first($v)) {
            'stringValue' => $v['stringValue'],
            'integerValue' => (int) $v['integerValue'],
            'doubleValue' => (float) $v['doubleValue'],
            'booleanValue' => (bool) $v['booleanValue'],
            'nullValue' => null,
            'timestampValue' => $v['timestampValue'],
            'mapValue' => $this->decodeFields($v['mapValue']['fields'] ?? []),
            'arrayValue' => array_map(fn ($x) => $this->decodeValue($x), $v['arrayValue']['values'] ?? []),
            default => null,
        };
    }

    protected function encodeFields(array $data): array
    {
        $out = [];
        foreach ($data as $k => $v) $out[$k] = $this->encodeValue($v);

        return $out;
    }

    protected function encodeValue($v): array
    {
        if ($v instanceof \DateTimeInterface) return ['timestampValue' => $v->format('Y-m-d\TH:i:s\Z')];
        if (is_null($v)) return ['nullValue' => null];
        if (is_bool($v)) return ['booleanValue' => $v];
        if (is_int($v)) return ['integerValue' => (string) $v];
        if (is_float($v)) return ['doubleValue' => $v];
        if (is_array($v)) {
            if ($v === [] || array_is_list($v)) {
                return ['arrayValue' => ['values' => array_map(fn ($x) => $this->encodeValue($x), $v)]];
            }
            return ['mapValue' => ['fields' => $this->encodeFields($v)]];
        }

        return ['stringValue' => (string) $v];
    }
}
