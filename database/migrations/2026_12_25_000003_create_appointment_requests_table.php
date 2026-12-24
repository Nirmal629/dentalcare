<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('appointment_requests')) {
            Schema::create('appointment_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->string('reference')->unique();
            $table->string('patient_name');
            $table->string('patient_email')->nullable()->index();
            $table->string('patient_phone', 32)->index();
            $table->string('service_key')->nullable();
            $table->date('preferred_date')->index();
            $table->string('preferred_time', 20);
            $table->string('status')->default('pending')->index();
            $table->timestamp('contact_consent_at');
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['organization_id', 'clinic_id', 'status', 'preferred_date'], 'ap_req_org_clinic_status_date_idx');
            $table->foreign(['organization_id', 'clinic_id'])->references(['organization_id', 'id'])->on('clinics')->cascadeOnDelete();
            });
        } elseif (! collect(Schema::getIndexes('appointment_requests'))->contains('name', 'ap_req_org_clinic_status_date_idx')) {
            Schema::table('appointment_requests', fn (Blueprint $table) => $table->index(['organization_id', 'clinic_id', 'status', 'preferred_date'], 'ap_req_org_clinic_status_date_idx'));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_requests');
    }
};
