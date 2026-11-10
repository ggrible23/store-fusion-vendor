<?php

namespace App\Http\Middleware;

use App\Services\Procurement\VendorScopeService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Access control for the ERP Supply Chain & Procurement module.
 *
 * Guests are handled by the `auth` middleware (declared first in the
 * controller constructor). This layer then guarantees:
 *   - the panel user is linked to a vendor store (data isolation), and
 *   - employees hold the "Manage Procurement" permission.
 *
 * The resolved vendor id is attached to the request so every procurement
 * query is scoped to it.
 */
class CheckProcurementAccess
{
    public function handle(Request $request, Closure $next)
    {
        if (! Auth::check()) {
            // XHRs get JSON (a redirect would arrive as unparsable HTML).
            return ($request->expectsJson() || $request->ajax())
                ? response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401)
                : redirect()->route('login');
        }

        $vendorId = VendorScopeService::vendorId();

        if (! $vendorId) {
            return $this->deny($request, 'No store is linked to this account.');
        }

        if (! VendorScopeService::canManageProcurement()) {
            return $this->deny($request, 'You do not have permission to manage procurement.');
        }

        $request->attributes->set('procurement_vendor_id', $vendorId);

        return $next($request);
    }

    protected function deny(Request $request, string $message)
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['status' => false, 'message' => $message], 403);
        }

        abort(403, $message);
    }
}
