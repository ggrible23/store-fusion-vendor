<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_quotations', function (Blueprint $table) {
            $table->id();
            $table->string('vendor_id', 64);
            $table->string('quote_number', 64);
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->string('supplier_name')->nullable();
            $table->foreignId('request_id')->nullable()->constrained('procurement_requests')->nullOnDelete();
            $table->string('status', 32)->default('pending');
            $table->date('quote_date');
            $table->date('valid_until')->nullable();
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('created_by_name')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->unsignedBigInteger('converted_po_id')->nullable();
            $table->timestamps();

            $table->unique(['vendor_id', 'quote_number'], 'supplier_quotations_vendor_quote_unique');
            $table->index(['vendor_id', 'status'], 'supplier_quotations_vendor_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_quotations');
    }
};
