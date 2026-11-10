<?php

namespace App\Http\Controllers;

use App\Services\Procurement\VendorScopeService;
use App\Services\StoreService;
use Illuminate\Http\Request;

/**
 * Server-side store creation for multi-store vendors.
 *
 * Store creation on this panel happens in the browser (Firestore writes);
 * this endpoint is the single chokepoint where the Admin-configured
 * "Maximum Stores Per Vendor" is enforced — the count check and the document
 * creation run inside StoreService::reserve() under a per-author MySQL lock,
 * so simultaneous requests cannot exceed the limit. The browser then fills in
 * the full store payload exactly as before.
 */
class StoreController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Reserve a store slot and create the skeleton document.
     *
     * 200 {status:true, store_id, current, limit}
     * 409 {status:false, code:'store_limit_reached', message, current, limit}
     * 403 missing store context / employee without the required permission
     * 503 lock busy · 500 create failure
     */
    public function store(Request $request)
    {
        $service = app(StoreService::class);

        $author = $service->resolveAuthor();
        if (! $author) {
            return response()->json([
                'status'  => false,
                'code'    => 'no_store_context',
                'message' => 'No store is linked to this account.',
            ], 403);
        }

        if (VendorScopeService::isEmployee() && ! VendorScopeService::canManage(VendorScopeService::STORE_INFORMATION_PERMISSION)) {
            return response()->json([
                'status'  => false,
                'code'    => 'forbidden',
                'message' => 'You do not have permission to create stores.',
            ], 403);
        }

        $result = $service->reserve($author);

        if (($result['ok'] ?? false) === true) {
            return response()->json([
                'status'   => true,
                'store_id' => $result['store_id'],
                'current'  => $result['current'],
                'limit'    => $result['limit'],
            ]);
        }

        $code = $result['code'] ?? 'create_failed';

        if ($code === 'limit_reached') {
            $current = min((int) $result['current'], (int) $result['limit']);
            $limit = (int) $result['limit'];
            $message = str_replace(
                ['{current}', '{max}'],
                [(string) $current, (string) $limit],
                trans('lang.store_limit_reached')
            );

            return response()->json([
                'status'  => false,
                'code'    => 'store_limit_reached',
                'message' => $message,
                'current' => $current,
                'limit'   => $limit,
            ], 409);
        }

        if ($code === 'lock_timeout') {
            return response()->json([
                'status'  => false,
                'code'    => 'busy',
                'message' => trans('lang.store_create_busy'),
            ], 503);
        }

        return response()->json([
            'status'  => false,
            'code'    => 'create_failed',
            'message' => trans('lang.store_create_failed'),
        ], 500);
    }
}
