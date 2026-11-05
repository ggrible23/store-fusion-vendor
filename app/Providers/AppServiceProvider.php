<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Cache;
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
        setcookie('XSRF-TOKEN-AK', bin2hex(env('FIREBASE_APIKEY')), time() + 3600, "/"); 
        setcookie('XSRF-TOKEN-AD', bin2hex(env('FIREBASE_AUTH_DOMAIN')), time() + 3600, "/"); 
        setcookie('XSRF-TOKEN-DU', bin2hex(env('FIREBASE_DATABASE_URL')), time() + 3600, "/"); 
        setcookie('XSRF-TOKEN-PI', bin2hex(env('FIREBASE_PROJECT_ID')), time() + 3600, "/"); 
        setcookie('XSRF-TOKEN-SB', bin2hex(env('FIREBASE_STORAGE_BUCKET')), time() + 3600, "/"); 
        setcookie('XSRF-TOKEN-MS', bin2hex(env('FIREBASE_MESSAAGING_SENDER_ID')), time() + 3600, "/"); 
        setcookie('XSRF-TOKEN-AI', bin2hex(env('FIREBASE_APP_ID')), time() + 3600, "/"); 
        setcookie('XSRF-TOKEN-MI', bin2hex(env('FIREBASE_MEASUREMENT_ID')), time() + 3600, "/"); 
        setcookie('XSRF-TOKEN-DB', bin2hex(env('FIREBASE_PROJECT_DB', '(default)')), time() + 3600, "/"); 
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {

        $openai_settings = FirestoreHelper::getDocument('settings/openai_settings');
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

            $vendorUserId = null;
            $role = null;
            $userDoc = null;
            $empVendorId = null;
            if (Auth::check()) {
                $vendorUser = VendorUsers::where('user_id', Auth::id())->first();
                $vendorUserId = $vendorUser ? $vendorUser->uuid : null;


                $userDoc = FirestoreHelper::getDocument('users/' . $vendorUser->uuid);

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

            // $view->with('vendorUserId', $vendorUserId);
            $view->with([
                'vendorUserId' => $vendorUserId,
                'authRole'     => $role,
                'authUser'     => $userDoc,
                'empVendorId' => $empVendorId
            ]);
        });
        
    }
}
