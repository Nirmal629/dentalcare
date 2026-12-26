<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('patient_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('clinic_id')->constrained()->restrictOnDelete();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->uuid('reference')->unique();
            $table->string('status', 24)->default('pending');
            $table->unsignedBigInteger('subtotal_paise')->default(0);
            $table->unsignedBigInteger('tax_paise')->default(0);
            $table->unsignedSmallInteger('tax_rate_bps')->default(0);
            $table->unsignedBigInteger('total_paise')->default(0);
            $table->string('payment_status', 24)->default('unpaid');
            $table->string('payment_reference', 120)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->string('refund_reason', 200)->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'patient_id', 'status']);
            $table->index(['organization_id', 'created_at']);
        });

        Schema::create('patient_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_order_id')->constrained('patient_orders')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('product_name', 160);
            $table->string('product_sku', 40);
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_paise');
            $table->unsignedBigInteger('total_paise');
            $table->timestamps();
            $table->index(['organization_id', 'patient_order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_order_items');
        Schema::dropIfExists('patient_orders');
    }
};
