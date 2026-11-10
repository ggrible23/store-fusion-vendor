<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('procurement_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('vendor_id', 64);
            $table->string('type', 40);
            $table->string('reference_type', 40)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('reference_number')->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('description')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_name')->nullable();
            $table->timestamps();

            $table->index(['vendor_id', 'created_at'], 'procurement_transactions_vendor_created_index');
            $table->index(['vendor_id', 'type'], 'procurement_transactions_vendor_type_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('procurement_transactions');
    }
};
