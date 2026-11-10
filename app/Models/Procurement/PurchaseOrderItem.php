<?php

namespace App\Models\Procurement;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderItem extends Model
{
    protected $table = 'purchase_order_items';

    protected $fillable = [
        'purchase_order_id',
        'product_id',
        'variant_id',
        'product_name',
        'quantity',
        'received_quantity',
        'unit_cost',
        'tax_rate',
        'line_total',
    ];

    protected $casts = [
        'quantity'          => 'integer',
        'received_quantity' => 'integer',
        'unit_cost'         => 'decimal:2',
        'tax_rate'          => 'decimal:2',
        'line_total'        => 'decimal:2',
    ];

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function receiptItems()
    {
        return $this->hasMany(InventoryReceiptItem::class, 'purchase_order_item_id');
    }

    public function remainingQuantity(): int
    {
        return max(0, $this->quantity - $this->received_quantity);
    }
}
