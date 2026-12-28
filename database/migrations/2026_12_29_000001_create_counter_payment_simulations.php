<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('counter_payment_simulations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('clinic_id');
            $table->unsignedBigInteger('patient_id');
            $table->unsignedBigInteger('appointment_request_id')->unique();
            $table->foreignId('integration_execution_id')->constrained('integration_executions')->restrictOnDelete();
            $table->uuid('reference')->unique();
            $table->unsignedBigInteger('amount_paise');
            $table->timestamps();
            $table->foreign(['organization_id', 'clinic_id', 'patient_id', 'appointment_request_id'], 'counter_simulation_visit_fk')
                ->references(['organization_id', 'clinic_id', 'patient_id', 'id'])->on('appointment_requests')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('counter_payment_simulations');
    }
};
