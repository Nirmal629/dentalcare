<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointment_requests', function (Blueprint $table): void {
            $table->string('request_type', 20)->default('standard')->after('reference');
            $table->foreignId('parent_appointment_request_id')->nullable()->after('request_type')->constrained('appointment_requests')->nullOnDelete();
            $table->index(['organization_id', 'doctor_user_id', 'request_type', 'preferred_date', 'status'], 'ap_req_followup_doctor_date_idx');
        });

        Schema::table('consultations', function (Blueprint $table): void {
            $table->date('follow_up_date')->nullable()->after('medicines');
            $table->string('follow_up_time', 20)->nullable()->after('follow_up_date');
            $table->timestamp('follow_up_consented_at')->nullable()->after('follow_up_time');
        });
    }

    public function down(): void
    {
        Schema::table('consultations', function (Blueprint $table): void {
            $table->dropColumn(['follow_up_date', 'follow_up_time', 'follow_up_consented_at']);
        });

        Schema::table('appointment_requests', function (Blueprint $table): void {
            $table->dropIndex('ap_req_followup_doctor_date_idx');
            $table->dropConstrainedForeignId('parent_appointment_request_id');
            $table->dropColumn('request_type');
        });
    }
};
