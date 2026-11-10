<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Services\Procurement\VendorScopeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Base for the ERP Supply Chain & Procurement controllers.
 *
 * Every procurement route sits behind `auth` + `procurement.access`, which
 * resolves and verifies the vendor store; controllers must still scope every
 * query through vendorId() so one vendor can never read another's data.
 */
abstract class ProcurementController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('procurement.access');
    }

    protected function vendorId(): string
    {
        return (string) VendorScopeService::vendorId();
    }

    /** @return array{id: int|null, name: string|null} */
    protected function actingUser(): array
    {
        $user = Auth::user();

        return [
            'id'   => $user?->id,
            'name' => $user?->name,
        ];
    }

    protected function jsonOk(array $payload = [], string $message = ''): JsonResponse
    {
        return response()->json(array_merge(['status' => true, 'message' => $message], $payload));
    }

    protected function jsonError(string $message, int $code = 422, array $errors = []): JsonResponse
    {
        $payload = ['status' => false, 'message' => $message];
        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $code);
    }

    /**
     * Generate a vendor-scoped document number such as PO-261105-A1B2.
     * Uniqueness is retried and enforced by a unique index in the schema.
     */
    protected function uniqueNumber(string $table, string $vendorId, string $prefix): string
    {
        for ($attempt = 0; $attempt < 6; $attempt++) {
            $candidate = $prefix . '-' . date('ymd') . '-' . strtoupper(Str::random(4));

            $exists = DB::table($table)
                ->where('vendor_id', $vendorId)
                ->where(
                    $table === 'purchase_orders' ? 'po_number' : ($table === 'supplier_quotations' ? 'quote_number' : 'receipt_number'),
                    $candidate
                )
                ->exists();

            if (! $exists) {
                return $candidate;
            }
        }

        return $prefix . '-' . date('ymd') . '-' . strtoupper(Str::random(6));
    }
}
