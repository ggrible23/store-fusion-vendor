<?php

namespace App\Models\Procurement;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_ORDERED = 'ordered';
    public const STATUS_PARTIALLY_RECEIVED = 'partially_received';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    /** Every status the UI can display / filter on. */
    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_ORDERED,
        self::STATUS_PARTIALLY_RECEIVED,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
    ];

    /** Allowed status transitions (enforced server-side). */
    public const TRANSITIONS = [
        self::STATUS_PENDING           => [self::STATUS_APPROVED, self::STATUS_CANCELLED],
        self::STATUS_APPROVED          => [self::STATUS_ORDERED, self::STATUS_CANCELLED],
        self::STATUS_ORDERED           => [self::STATUS_PARTIALLY_RECEIVED, self::STATUS_COMPLETED, self::STATUS_CANCELLED],
        self::STATUS_PARTIALLY_RECEIVED => [self::STATUS_COMPLETED],
        self::STATUS_COMPLETED         => [],
        self::STATUS_CANCELLED         => [],
    ];

    /** Statuses whose line items may still be edited. */
    public const EDITABLE_STATUSES = [self::STATUS_PENDING, self::STATUS_APPROVED];

    /** Statuses that can receive stock against them. */
    public const RECEIVABLE_STATUSES = [self::STATUS_ORDERED, self::STATUS_PARTIALLY_RECEIVED];

    protected $table = 'purchase_orders';

    protected $fillable = [
        'vendor_id',
        'po_number',
        'supplier_id',
        'supplier_name',
        'status',
        'expected_date',
        'notes',
        'subtotal',
        'tax_amount',
        'discount_amount',
        'total_amount',
        'quotation_id',
        'request_id',
        'created_by',
        'created_by_name',
        'approved_at',
        'ordered_at',
        'completed_at',
        'cancelled_at',
    ];

    protected $casts = [
        'subtotal'       => 'decimal:2',
        'tax_amount'     => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount'   => 'decimal:2',
        'expected_date'  => 'date',
        'approved_at'    => 'datetime',
        'ordered_at'     => 'datetime',
        'completed_at'   => 'datetime',
        'cancelled_at'   => 'datetime',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(InventoryReceipt::class);
    }

    public function scopeForVendor($query, string $vendorId)
    {
        return $query->where('vendor_id', $vendorId);
    }

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }

    public function isEditable(): bool
    {
        return in_array($this->status, self::EDITABLE_STATUSES, true);
    }

    public function isReceivable(): bool
    {
        return in_array($this->status, self::RECEIVABLE_STATUSES, true);
    }

    /** True when every ordered unit has been received. */
    public function fullyReceived(): bool
    {
        foreach ($this->items as $item) {
            if ($item->received_quantity < $item->quantity) {
                return false;
            }
        }

        return $this->items->isNotEmpty();
    }

    /** Recalculate totals from the current line items and persist them. */
    public function recalculateTotals(): void
    {
        $subtotal = 0.0;
        $tax = 0.0;

        foreach ($this->items as $item) {
            $line = $item->quantity * $item->unit_cost;
            $subtotal += $line;
            $tax += $line * ($item->tax_rate / 100);
        }

        $this->subtotal = round($subtotal, 2);
        $this->tax_amount = round($tax, 2);
        $this->total_amount = round($subtotal + $tax - $this->discount_amount, 2);
        $this->save();
    }
}
