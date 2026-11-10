<?php

namespace App\Models\Procurement;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryReceipt extends Model
{
    protected $table = 'inventory_receipts';

    protected $fillable = [
        'vendor_id',
        'receipt_number',
        'purchase_order_id',
        'supplier_name',
        'received_by',
        'received_by_name',
        'received_at',
        'total_amount',
        'stock_synced',
        'notes',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'stock_synced' => 'boolean',
        'received_at'  => 'datetime',
    ];

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InventoryReceiptItem::class, 'inventory_receipt_id');
    }

    public function scopeForVendor($query, string $vendorId)
    {
        return $query->where('vendor_id', $vendorId);
    }
}
