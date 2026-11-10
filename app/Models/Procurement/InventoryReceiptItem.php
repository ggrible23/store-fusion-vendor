<?php

namespace App\Models\Procurement;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryReceiptItem extends Model
{
    protected $table = 'inventory_receipt_items';

    protected $fillable = [
        'inventory_receipt_id',
        'purchase_order_item_id',
        'product_id',
        'variant_id',
        'product_name',
        'quantity_received',
        'unit_cost',
        'stock_synced',
    ];

    protected $casts = [
        'quantity_received' => 'integer',
        'unit_cost'         => 'decimal:2',
        'stock_synced'      => 'boolean',
    ];

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(InventoryReceipt::class, 'inventory_receipt_id');
    }

    public function purchaseOrderItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderItem::class, 'purchase_order_item_id');
    }
}
