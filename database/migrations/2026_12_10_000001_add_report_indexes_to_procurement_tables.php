<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes backing the procurement dashboard and reports pages.
 *
 * Both pages filter a vendor's rows by a date range and then sort newest
 * first. Before this migration `purchase_orders` only carried
 * (vendor_id, status), so every report load scanned the vendor's whole order
 * history to apply DATE(created_at); `inventory_receipts` had no usable
 * (vendor_id, received_at) path at all.
 *
 * procurement_transactions already ships (vendor_id, created_at) — that index
 * only becomes usable once the query stops wrapping the column in DATE()
 * (see DashboardController::reports).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->index(['vendor_id', 'created_at'], 'purchase_orders_vendor_created_index');
        });

        Schema::table('inventory_receipts', function (Blueprint $table) {
            $table->index(['vendor_id', 'received_at'], 'inventory_receipts_vendor_received_index');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropIndex('purchase_orders_vendor_created_index');
        });

        Schema::table('inventory_receipts', function (Blueprint $table) {
            $table->dropIndex('inventory_receipts_vendor_received_index');
        });
    }
};
