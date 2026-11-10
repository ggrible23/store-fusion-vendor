<?php

namespace App\Models\Procurement;

use Illuminate\Database\Eloquent\Model;

class ProcurementTransaction extends Model
{
    public const TYPE_PO_CREATED = 'po_created';
    public const TYPE_PO_APPROVED = 'po_approved';
    public const TYPE_PO_ORDERED = 'po_ordered';
    public const TYPE_PO_RECEIVED = 'po_received';
    public const TYPE_PO_CANCELLED = 'po_cancelled';
    public const TYPE_QUOTATION_ACCEPTED = 'quotation_accepted';
    public const TYPE_REQUEST_APPROVED = 'request_approved';
    public const TYPE_REQUEST_REJECTED = 'request_rejected';

    protected $table = 'procurement_transactions';

    protected $fillable = [
        'vendor_id',
        'type',
        'reference_type',
        'reference_id',
        'reference_number',
        'amount',
        'description',
        'user_id',
        'user_name',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function scopeForVendor($query, string $vendorId)
    {
        return $query->where('vendor_id', $vendorId);
    }

    /**
     * Record a procurement activity in the audit/transaction ledger.
     * Failures never break the business operation that triggered them.
     */
    public static function record(
        string $vendorId,
        string $type,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $referenceNumber = null,
        float $amount = 0,
        ?string $description = null,
        ?int $userId = null,
        ?string $userName = null
    ): void {
        try {
            static::create([
                'vendor_id'        => $vendorId,
                'type'             => $type,
                'reference_type'   => $referenceType,
                'reference_id'     => $referenceId,
                'reference_number' => $referenceNumber,
                'amount'           => round($amount, 2),
                'description'      => $description,
                'user_id'          => $userId,
                'user_name'        => $userName,
            ]);
        } catch (\Throwable $e) {
            logger()->error('Failed to record procurement transaction', [
                'type' => $type,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
