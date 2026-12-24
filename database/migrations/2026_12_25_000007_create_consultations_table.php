<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('clinic_id')->constrained()->restrictOnDelete();
            $table->foreignId('appointment_request_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_user_id')->constrained('users')->restrictOnDelete();
            $table->text('diagnosis');
            $table->text('recommendations')->nullable();
            $table->text('medicines')->nullable();
            $table->string('status', 20)->default('completed');
            $table->timestamp('completed_at');
            $table->timestamps();
            $table->index(['organization_id', 'doctor_user_id', 'completed_at'], 'consult_org_doctor_completed_idx');
            $table->index(['organization_id', 'clinic_id', 'completed_at'], 'consult_org_clinic_completed_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consultations');
    }
};
