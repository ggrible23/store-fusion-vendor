<?php

namespace App\Models\Procurement;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcurementRequest extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CONVERTED = 'converted';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_REJECTED,
        self::STATUS_CONVERTED,
        self::STATUS_CANCELLED,
    ];

    public const TRANSITIONS = [
        self::STATUS_PENDING  => [self::STATUS_APPROVED, self::STATUS_REJECTED, self::STATUS_CANCELLED],
        self::STATUS_APPROVED => [self::STATUS_CONVERTED, self::STATUS_CANCELLED],
        self::STATUS_REJECTED => [],
        self::STATUS_CONVERTED => [],
        self::STATUS_CANCELLED => [],
    ];

    protected $table = 'procurement_requests';

    protected $fillable = [
        'vendor_id',
        'title',
        'description',
        'product_id',
        'product_name',
        'quantity',
        'needed_by',
        'supplier_id',
        'supplier_name',
        'status',
        'priority',
        'requested_by',
        'requested_by_name',
        'purchase_order_id',
        'review_note',
        'reviewed_at',
    ];

    protected $casts = [
        'quantity'    => 'integer',
        'needed_by'   => 'date',
        'reviewed_at' => 'datetime',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function scopeForVendor($query, string $vendorId)
    {
        return $query->where('vendor_id', $vendorId);
    }

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }
}
