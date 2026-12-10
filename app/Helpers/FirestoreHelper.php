<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class FirestoreHelper
{
    /**
     * Per-request memo of FirestoreHelper::getDocumentCached() results.
     *
     * A single dashboard page renders ~5 view instances, and the shared view
     * composer asks for the same documents from each of them. Memoising here
     * collapses those repeats into one read (and one cache lookup) per request.
     * PHP gives us one process per request, so a plain static is enough — and
     * it never leaks across requests the way a singleton would.
     *
     * @var array<string, array{0: bool, 1: mixed}>
     */
    protected static array $memo = [];

    /** Sentinel used to cache "this document does not exist" as a real value. */
    protected const NULL_SENTINEL = "\0fs_null";

    protected static function baseUrl()
    {
        $projectId = config('firebase.project_id');
        $projectDb = config('firebase.project_db');
        return "https://firestore.googleapis.com/v1/projects/{$projectId}/databases/{$projectDb}/documents";
    }

    /** Convert Firestore REST fields → clean PHP array */
    protected static function decodeFields($fields)
    {
        $result = [];
        foreach ($fields as $key => $value) {
            
            $type = array_key_first($value);
            $val = $value[$type];

            switch ($type) {
                case 'mapValue':
                    $result[$key] = self::decodeFields($val['fields'] ?? []);
                    break;

                case 'arrayValue':
                    $arr = [];
                    foreach ($val['values'] ?? [] as $v) {
                        $arr[] = self::decodeFields(['x' => $v])['x'];
                    }
                    $result[$key] = $arr;
                    break;

                case 'integerValue':
                    $result[$key] = (int) $val;
                    break;

                case 'doubleValue':
                    $result[$key] = (float) $val;
                    break;

                case 'booleanValue':
                    $result[$key] = (bool) $val;
                    break;

                default:
                    $result[$key] = $val;
            }
        }

        return $result;
    }

    /** Convert PHP array → Firestore REST fields */
    protected static function encodeFields(array $fields)
    {
        $formatted = [];

        foreach ($fields as $key => $value) {
            if (is_string($value)) {
                $formatted[$key] = ['stringValue' => $value];
            } elseif (is_int($value)) {
                $formatted[$key] = ['integerValue' => (string) $value];
            } elseif (is_float($value)) {
                $formatted[$key] = ['doubleValue' => $value];
            } elseif (is_bool($value)) {
                $formatted[$key] = ['booleanValue' => $value];
            } elseif (is_array($value)) {
                // associative → mapValue, numeric → arrayValue
                $isAssoc = array_keys($value) !== range(0, count($value) - 1);
                if ($isAssoc) {
                    $formatted[$key] = ['mapValue' => ['fields' => self::encodeFields($value)]];
                } else {
                    $formatted[$key] = [
                        'arrayValue' => ['values' => array_map(fn($v) => ['stringValue' => $v], $value)]
                    ];
                }
            } else {
                $formatted[$key] = ['stringValue' => (string) $value];
            }
        }

        return $formatted;
    }

    /** Get vakue of field based on data type */
    private static function getFirestoreValue($value)
    {
        if (is_int($value)) {
            return ['integerValue' => $value];
        } elseif (is_float($value)) {
            return ['doubleValue' => $value];
        } elseif (is_bool($value)) {
            return ['booleanValue' => $value];
        } elseif ($value instanceof \DateTime) {
            return ['timestampValue' => $value->format(\DateTime::ATOM)];
        } elseif (is_array($value)) {
            return ['arrayValue' => ['values' => array_map(fn($v) => self::getFirestoreValue($v), $value)]];
        } else {
            // Default: string
            return ['stringValue' => (string)$value];
        }
    }

    /**
     * Every Firestore call is a blocking HTTPS round trip made while a page is
     * rendering. Guzzle's default timeout is 30s, so one degraded request could
     * stall navigation for half a minute; bound it so a slow Google API degrades
     * to "missing data" instead of a hung dashboard.
     */
    protected static function client()
    {
        $timeout = (int) config('firebase.http_timeout', 8);

        return Http::timeout($timeout)->connectTimeout(min(5, $timeout));
    }

    /**
     * Get document as clean array — always hits the network.
     *
     * Use this for documents this panel writes (read-after-write must see the
     * new value). Read-only documents should use getDocumentCached().
     */
    public static function getDocument($path)
    {
        $url = self::baseUrl() . "/{$path}";
        $response = self::client()->get($url);

        if (!$response->successful()) return null;

        $data = $response->json();

        return isset($data['fields']) ? self::decodeFields($data['fields']) : null;
    }

    /**
     * getDocument() with cross-request and per-request caching.
     *
     * Intended for documents that only an admin edits (settings/*, the panel
     * user's Firestore profile, employee roles) and that were previously read
     * once per rendered view. Both a cache MISS and "document not found" are
     * memoised, so a missing document does not silently degrade back to one
     * round trip per request.
     *
     * @param  int|null  $ttl  Seconds; null uses firebase.cache_ttl, 0 bypasses the cache.
     */
    public static function getDocumentCached($path, ?int $ttl = null): ?array
    {
        $ttl = $ttl ?? (int) config('firebase.cache_ttl', 60);

        if ($ttl <= 0) {
            return self::getDocument($path);
        }

        if (array_key_exists($path, self::$memo)) {
            $hit = self::$memo[$path];

            return $hit[0] ? $hit[1] : null;
        }

        $key = 'fs_doc:' . md5($path);
        $stored = Cache::get($key);

        if (is_array($stored) && array_key_exists('v', $stored)) {
            $value = $stored['v'] === self::NULL_SENTINEL ? null : $stored['v'];
        } else {
            $value = self::getDocument($path);
            Cache::put($key, [
                'v' => $value === null ? self::NULL_SENTINEL : $value,
            ], $ttl);
        }

        self::$memo[$path] = [true, $value];

        return $value;
    }

    /** Drop the per-request memo (used by tests). */
    public static function flushMemo(): void
    {
        self::$memo = [];
    }

    /**
     * Forget a cached document — call after writing to it so the next read in
     * any process sees the new value instead of waiting out the TTL.
     */
    public static function forgetDocument($path): void
    {
        unset(self::$memo[$path]);
        Cache::forget('fs_doc:' . md5($path));
    }

    /** Get all documents using collection clean array */
    public static function getCollection($collection)
    {
        $url = self::baseUrl() . "/{$collection}";
        $response = self::client()->get($url);

        if (!$response->successful()) return [];

        $data = $response->json();

        $documents = [];
        foreach ($data['documents'] ?? [] as $document) {
            $fields = $document['fields'] ?? [];
            $documents[] = self::decodeFields($fields);
        }

        return $documents;
    }

    /** Get document using query clean array */
    public static function queryCollection($collection, $field, $op, $value)
    {
        // Detect Firestore-compatible value type
        $firestoreValue = self::getFirestoreValue($value);
        $projectId = config('firebase.project_id');

        // Firestore operator mapping
        $mappedOp = match ($op) {
            '==' => 'EQUAL',
            '>'  => 'GREATER_THAN',
            '>=' => 'GREATER_THAN_OR_EQUAL',
            '<'  => 'LESS_THAN',
            '<=' => 'LESS_THAN_OR_EQUAL',
            '!=' => 'NOT_EQUAL',
            'array-contains' => 'ARRAY_CONTAINS',
            default => strtoupper($op),
        };
        
        $url = self::baseUrl() . ":runQuery";

        $query = [
            'parent' => "projects/".$projectId."/databases/(default)/documents",
            'structuredQuery' => [
                'from' => [['collectionId' => $collection]],
                'where' => [
                    'fieldFilter' => [
                        'field' => ['fieldPath' => $field],
                        'op' => $mappedOp,
                        'value' => $firestoreValue,
                    ],
                ],
            ],
        ];

        $response = self::client()->post($url, $query);

        if (!$response->successful()) {
            logger()->error('Firestore query failed', [
                'url' => $url,
                'query' => $query,
                'response' => $response->json(),
            ]);
            return null;
        }

        $documents = [];
        foreach ($response->json() as $doc) {
            if (isset($doc['document']['fields'])) {
                $documents[] = self::decodeFields($doc['document']['fields']);
            }
        }

        return $documents;
    }

    /**
     * Query a collection and return each document with its id.
     * Returns [ ['id' => 'docId', 'data' => [...]], ... ] — unlike
     * queryCollection() the Firestore document id is preserved, which callers
     * need when the id IS the foreign key (e.g. vendors/{id}).
     *
     * @param  int  $limit   Defaults to 1 (a "find one match" helper). Pass a
     *                       higher value to read every match — e.g. all the
     *                       stores a single owner has.
     */
    public static function queryCollectionWithIds($collection, $field, $op, $value, int $limit = 1)
    {
        $firestoreValue = self::getFirestoreValue($value);
        $projectId = config('firebase.project_id');

        $mappedOp = match ($op) {
            '==' => 'EQUAL',
            '>'  => 'GREATER_THAN',
            '>=' => 'GREATER_THAN_OR_EQUAL',
            '<'  => 'LESS_THAN',
            '<=' => 'LESS_THAN_OR_EQUAL',
            '!=' => 'NOT_EQUAL',
            'array-contains' => 'ARRAY_CONTAINS',
            default => strtoupper($op),
        };

        $url = self::baseUrl() . ":runQuery";

        $query = [
            'parent' => "projects/".$projectId."/databases/(default)/documents",
            'structuredQuery' => [
                'from' => [['collectionId' => $collection]],
                'where' => [
                    'fieldFilter' => [
                        'field' => ['fieldPath' => $field],
                        'op' => $mappedOp,
                        'value' => $firestoreValue,
                    ],
                ],
                'limit' => max(1, $limit),
            ],
        ];

        $response = self::client()->post($url, $query);

        if (!$response->successful()) {
            logger()->error('Firestore query failed', [
                'url' => $url,
                'query' => $query,
                'response' => $response->json(),
            ]);
            return [];
        }

        $documents = [];
        foreach ($response->json() as $doc) {
            if (isset($doc['document']['fields'])) {
                $name = $doc['document']['name'] ?? '';
                $documents[] = [
                    'id' => $name !== '' ? substr($name, strrpos($name, '/') + 1) : null,
                    'data' => self::decodeFields($doc['document']['fields']),
                ];
            }
        }

        return $documents;
    }

    /** Set document from clean array */
    public static function setDocument($path, array $data)
    {
        $url = self::baseUrl() . "/{$path}";
        $payload = ['fields' => self::encodeFields($data)];

        $response = self::client()->patch($url, $payload);

        if (!$response->successful()) return null;

        // The write invalidates any cached copy — drop it so the next read in
        // this or another process does not serve the pre-write document.
        self::forgetDocument($path);

        $result = $response->json();
        return isset($result['fields']) ? self::decodeFields($result['fields']) : null;
    }
}