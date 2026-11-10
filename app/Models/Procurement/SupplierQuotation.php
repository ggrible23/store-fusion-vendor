<?php

namespace App\Models\Procurement;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupplierQuotation extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_EXPIRED = 'expired';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_ACCEPTED,
        self::STATUS_REJECTED,
        self::STATUS_EXPIRED,
    ];

    public const TRANSITIONS = [
        self::STATUS_PENDING  => [self::STATUS_ACCEPTED, self::STATUS_REJECTED, self::STATUS_EXPIRED],
        self::STATUS_ACCEPTED => [],
        self::STATUS_REJECTED => [],
        self::STATUS_EXPIRED => [],
    ];

    protected $table = 'supplier_quotations';

    protected $fillable = [
        'vendor_id',
        'quote_number',
        'supplier_id',
        'supplier_name',
        'request_id',
        'status',
        'quote_date',
        'valid_until',
        'total_amount',
        'notes',
        'created_by',
        'created_by_name',
        'accepted_at',
        'converted_po_id',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'quote_date'   => 'date',
        'valid_until'  => 'date',
        'accepted_at'  => 'datetime',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(ProcurementRequest::class, 'request_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class);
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
