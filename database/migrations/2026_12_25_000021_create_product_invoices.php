<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('product_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('clinic_id');
            $table->unsignedBigInteger('patient_id');
            $table->unsignedBigInteger('appointment_request_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('recorded_by');
            $table->uuid('reference')->unique();
            $table->string('product_name', 160);
            $table->string('product_sku', 40);
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_paise');
            $table->unsignedBigInteger('total_paise');
            $table->string('channel', 20);
            $table->string('account');
            $table->timestamp('paid_at');
            $table->unique(['organization_id', 'reference']);
            $table->index(['organization_id', 'clinic_id', 'paid_at']);
            $table->foreign(['organization_id', 'clinic_id', 'patient_id', 'appointment_request_id'], 'product_invoice_visit_fk')
                ->references(['organization_id', 'clinic_id', 'patient_id', 'id'])->on('appointment_requests')->restrictOnDelete();
            $table->foreign('product_id')->references('id')->on('products')->restrictOnDelete();
            $table->foreign(['organization_id', 'recorded_by'], 'product_invoice_actor_fk')
                ->references(['organization_id', 'user_id'])->on('organization_user')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_invoices');
    }
};
