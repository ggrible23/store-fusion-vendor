<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('vendor_id', 64);
            $table->string('receipt_number', 64);
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->string('supplier_name')->nullable();
            $table->unsignedBigInteger('received_by')->nullable();
            $table->string('received_by_name')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->decimal('total_amount', 12, 2)->default(0);
            // True when every line item's stock has been written to Firestore vendor_products.
            $table->boolean('stock_synced')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['vendor_id', 'receipt_number'], 'inventory_receipts_vendor_receipt_unique');
            $table->index('purchase_order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_receipts');
    }
};
