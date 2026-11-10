<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_receipt_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_receipt_id')->constrained('inventory_receipts')->cascadeOnDelete();
            $table->foreignId('purchase_order_item_id')->nullable()->constrained('purchase_order_items')->nullOnDelete();
            $table->string('product_id', 64)->nullable();
            $table->string('variant_id', 64)->nullable();
            $table->string('product_name');
            $table->unsignedInteger('quantity_received');
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->boolean('stock_synced')->default(false);
            $table->timestamps();

            $table->index('inventory_receipt_id');
            $table->index('purchase_order_item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_receipt_items');
    }
};
