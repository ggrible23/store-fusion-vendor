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
];
