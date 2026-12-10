<?php

/*
|--------------------------------------------------------------------------
| Firebase web + server configuration
|--------------------------------------------------------------------------
|
| These values are read from .env HERE (and only here) so they keep working
| when the config is cached with `php artisan config:cache`. Calling env()
| outside of config/*.php returns null once the config is cached, which is
| what emptied the XSRF-TOKEN-* cookies and broke the panel's Firebase SDK.
|
| The browser reads them from the XSRF-TOKEN-* cookies set in
| AppServiceProvider (hex-encoded, see public/js/jquery.validate.js).
|
 */

return [
    'api_key'             => env('FIREBASE_APIKEY'),
    'auth_domain'         => env('FIREBASE_AUTH_DOMAIN'),
    'database_url'        => env('FIREBASE_DATABASE_URL'),
    'project_id'          => env('FIREBASE_PROJECT_ID'),
    'storage_bucket'      => env('FIREBASE_STORAGE_BUCKET'),
    'messaging_sender_id' => env('FIREBASE_MESSAAGING_SENDER_ID'),
    'app_id'              => env('FIREBASE_APP_ID'),
    'measurement_id'      => env('FIREBASE_MEASUREMENT_ID'),

    // Named Firestore database. Unset or "(default)" means the live database.
    'project_db' => env('FIREBASE_PROJECT_DB', '(default)'),

    // Service-account json path, relative to the project root.
    'credentials' => env('FIREBASE_CREDENTIALS', 'storage/app/firebase/credentials.json'),

    /*
    |--------------------------------------------------------------------------
    | Firestore REST client tuning
    |--------------------------------------------------------------------------
    |
    | Every server-side Firestore read used to be a blocking HTTPS round trip
    | with Guzzle's default 30s timeout, and none of them were cached. The
    | dashboard layout alone triggered one read per rendered view, so a single
    | page navigation issued ~24 Google API calls.
    |
    | `http_timeout` bounds how long one read may stall a page. `cache_ttl`
    | is how long read-only documents (settings, the panel user's profile,
    | employee roles) are reused across requests; 0 disables caching entirely.
    | Documents that are written by this panel should be read with
    | FirestoreHelper::getDocument() (uncached) instead.
    |
    */
    'http_timeout' => (int) env('FIRESTORE_HTTP_TIMEOUT', 8),
    'cache_ttl'    => (int) env('FIRESTORE_CACHE_TTL', 60),

    /*
     | Employee role / permission documents are the exception: this panel
     | WRITES them (role create, edit and delete), and the server reads them
     | to authorise procurement access. Caching them for the full cache_ttl
     | would delay a permission change, so they get a much shorter window —
     | long enough to collapse the burst of page loads that follows an edit,
     | short enough that a revocation is felt almost immediately. Set to 0 to
     | always read them fresh.
     */
    'permission_cache_ttl' => (int) env('FIRESTORE_PERMISSION_CACHE_TTL', 10),
];
