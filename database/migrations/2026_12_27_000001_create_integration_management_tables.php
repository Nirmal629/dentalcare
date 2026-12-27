<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_configurations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('clinic_id')->nullable();
            $table->string('scope_key', 80);
            $table->string('integration_key', 64);
            $table->string('mode', 16)->default('disabled');
            $table->boolean('enabled')->default(false);
            $table->longText('settings')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_executed_at')->nullable();
            $table->timestamp('last_success_at')->nullable();
            $table->timestamp('last_failure_at')->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'scope_key', 'integration_key'], 'integration_configuration_scope_unique');
            $table->index(['organization_id', 'clinic_id', 'integration_key'], 'integration_configuration_lookup');
            $table->foreign(['organization_id', 'clinic_id'], 'integration_configuration_clinic_fk')
                ->references(['organization_id', 'id'])->on('clinics')->cascadeOnDelete();
        });

        Schema::create('integration_executions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('integration_configuration_id')->nullable()->constrained('integration_configurations')->nullOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('clinic_id')->nullable();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('integration_key', 64);
            $table->string('operation', 80);
            $table->string('mode', 16);
            $table->string('status', 24);
            $table->boolean('is_simulated')->default(false);
            $table->boolean('retryable')->default(false);
            $table->string('execution_reference', 100)->nullable()->unique();
            $table->unsignedSmallInteger('attempt_count')->default(0);
            $table->json('request_metadata')->nullable();
            $table->json('response_metadata')->nullable();
            $table->string('error_summary', 500)->nullable();
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'integration_key', 'created_at'], 'integration_execution_history');
            $table->index(['organization_id', 'status', 'created_at'], 'integration_execution_status');
            $table->foreign(['organization_id', 'clinic_id'], 'integration_execution_clinic_fk')
                ->references(['organization_id', 'id'])->on('clinics')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_executions');
        Schema::dropIfExists('integration_configurations');
    }
};
