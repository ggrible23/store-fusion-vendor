<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('procurement_requests', function (Blueprint $table) {
            $table->id();
            $table->string('vendor_id', 64);
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('product_id', 64)->nullable();
            $table->string('product_name')->nullable();
            $table->unsignedInteger('quantity');
            $table->date('needed_by')->nullable();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->string('supplier_name')->nullable();
            $table->string('status', 32)->default('pending');
            $table->string('priority', 16)->default('normal');
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->string('requested_by_name')->nullable();
            $table->unsignedBigInteger('purchase_order_id')->nullable();
            $table->string('review_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['vendor_id', 'status'], 'procurement_requests_vendor_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('procurement_requests');
    }
};
