<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Helpers\FirestoreHelper;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\App;

class FirebaseMaintenance
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = Session::get('locale', config('app.locale'));
        App::setLocale($locale);

        // Admin-edited switch, checked on EVERY request. It used to be a fresh
        // blocking Firestore round trip per navigation (before any controller
        // code ran); cache it so the check is free and a toggle still applies
        // within firebase.cache_ttl seconds.
        $maintenance_settings = FirestoreHelper::getDocumentCached('settings/maintenance_mode_settings');
        if (!empty($maintenance_settings)) {
            if (($maintenance_settings['restaurantApp'] ?? false) === true) {
                return response()->view('maintenance');
            }
        }
        return $next($request);
    }
}
