<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gateway_links', function (Blueprint $table): void {
            $table->string('mode', 16)->default('live')->after('status');
            $table->boolean('is_simulated')->default(false)->after('mode');
        });

        Schema::create('simulated_payment_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('clinic_id');
            $table->unsignedBigInteger('patient_id');
            $table->unsignedBigInteger('appointment_request_id');
            $table->foreignId('gateway_link_id')->unique()->constrained('gateway_links')->restrictOnDelete();
            $table->foreignId('integration_execution_id')->constrained('integration_executions')->restrictOnDelete();
            $table->uuid('reference')->unique();
            $table->unsignedBigInteger('amount_paise');
            $table->string('status', 24);
            $table->timestamp('simulated_at')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'clinic_id', 'status', 'created_at'], 'simulated_payment_scope_status');
            $table->foreign(['organization_id', 'clinic_id', 'patient_id', 'appointment_request_id'], 'simulated_payment_visit_fk')
                ->references(['organization_id', 'clinic_id', 'patient_id', 'id'])->on('appointment_requests')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('simulated_payment_transactions');
        Schema::table('gateway_links', function (Blueprint $table): void {
            $table->dropColumn(['mode', 'is_simulated']);
        });
    }
};
