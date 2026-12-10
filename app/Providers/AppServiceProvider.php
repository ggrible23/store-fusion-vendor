<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Helpers\FirestoreHelper;
use App\Models\VendorUsers;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        /*
         * Firebase web config is handed to the browser as hex-encoded cookies
         * (read by public/js/jquery.cookie.js + jquery.validate.js).
         *
         * IMPORTANT: read via config(), never env(). env() outside config/*.php
         * returns null as soon as `php artisan config:cache` has been run, and an
         * empty value makes PHP emit "Set-Cookie: XSRF-TOKEN-AK=deleted", so the
         * browser never receives the config and firebase.initializeApp() never
         * runs ("No Firebase App '[DEFAULT]' has been created").
         */
        $firebaseCookies = [
            'XSRF-TOKEN-AK' => 'api_key',
            'XSRF-TOKEN-AD' => 'auth_domain',
            'XSRF-TOKEN-DU' => 'database_url',
            'XSRF-TOKEN-PI' => 'project_id',
            'XSRF-TOKEN-SB' => 'storage_bucket',
            'XSRF-TOKEN-MS' => 'messaging_sender_id',
            'XSRF-TOKEN-AI' => 'app_id',
            'XSRF-TOKEN-MI' => 'measurement_id',
            'XSRF-TOKEN-DB' => 'project_db',
        ];

        foreach ($firebaseCookies as $cookie => $key) {
            $value = (string) config("firebase.{$key}");

            if ($value === '') {
                // Surface the real problem instead of letting the panel die with
                // a cryptic client-side Firebase error later on.
                //
                // This runs inside register(), i.e. while providers are still
                // being registered, so it must NOT resolve container services
                // (Cache, Mail, ...) - only a per-process static flag is used to
                // avoid flooding the log (one line per FPM worker / CLI run).
                static $warned = [];

                if (! isset($warned[$key])) {
                    $warned[$key] = true;

                    try {
                        Log::warning("Firebase config value 'firebase.{$key}' is empty - the {$cookie} cookie was not sent to the browser. Check the FIREBASE_* values in .env and refresh the config cache (php artisan config:clear).");
                    } catch (\Throwable $e) {
                        // Diagnostics must never break boot.
                    }
                }

                continue;
            }

            setcookie($cookie, bin2hex($value), time() + 3600, "/");
        }
    }

    /**
     * Shared auth-derived view data, resolved once per request.
     *
     * The wildcard view composer below used to run its body for EVERY rendered
     * view instance. A page renders layouts.app + header + menu + footer + the
     * page itself, so one navigation issued 5 identical `vendor_users` queries
     * and 5 blocking Firestore reads of the same users/{uuid} document — the
     * single biggest cause of slow dashboard navigation. Static memoisation
     * collapses that to one of each; FirestoreHelper::getDocumentCached() then
     * reuses it across requests too.
     *
     * @var array<string, mixed>|null
     */
    protected static ?array $sharedAuth = null;

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {

        $openai_settings = FirestoreHelper::getDocumentCached('settings/openai_settings');
        if (!empty($openai_settings)) {
            if (!empty($openai_settings['api_key'])) {
                Config::set('openai.api_key', $openai_settings['api_key']);
            }
            if (!empty($openai_settings['organization'])) {
                Config::set('openai.organization', $openai_settings['organization']);
            }
        }

        view()->composer('*', function ($view) use ($openai_settings) {
            $view->with('openai_settings', $openai_settings);

            // Panel accent colour. Firestore settings/globalSettings.store_panel_color is the
            // source of truth; the login page mirrors it into the store_panel_color cookie so
            // the very first paint is already branded (no flash of the default purple).
            // layouts/app.blade.php turns it into the --admin-panel-color CSS variables.
            $view->with(
                'admin_panel_color',
                isset($_COOKIE['store_panel_color']) ? $_COOKIE['store_panel_color'] : '#844AEF'
            );

            $view->with(self::sharedAuthData());
        });

    }

    /**
     * @return array{vendorUserId: ?string, authRole: ?string, authUser: mixed, empVendorId: ?string}
     */
    protected static function sharedAuthData(): array
    {
        if (static::$sharedAuth !== null) {
            return static::$sharedAuth;
        }

        $vendorUserId = null;
        $role = null;
        $userDoc = null;
        $empVendorId = null;

        if (Auth::check()) {
            // vendor_users maps one Laravel account to ONE Firestore identity
            // (uuid) — it is a login mapping, not the store list. Stores are
            // `vendors.author`. If a legacy account somehow has several rows,
            // take the oldest one so the resolved identity (and therefore
            // every shared view's vendorUserId) is stable between requests.
            $vendorUser = VendorUsers::where('user_id', Auth::id())->orderBy('id')->first();
            $vendorUserId = $vendorUser ? $vendorUser->uuid : null;

            // Guarded: an authenticated user with no vendor_users row (e.g. an
            // admin account) used to fatal here on $vendorUser->uuid.
            $userDoc = $vendorUserId
                ? FirestoreHelper::getDocumentCached('users/' . $vendorUserId)
                : null;

            if (!empty($userDoc)) {

                $role = $userDoc['role'] ?? null;

                if ($role === 'vendor') {

                    $vendorUserId = $vendorUser ? $vendorUser->uuid : null;
                }

                if ($role === 'employee') {
                    $empVendorId = $userDoc['vendorID'] ?? null;
                }
            }
        }

        return static::$sharedAuth = [
            'vendorUserId' => $vendorUserId,
            'authRole'     => $role,
            'authUser'     => $userDoc,
            'empVendorId'  => $empVendorId,
        ];
    }
}
