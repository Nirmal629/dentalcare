<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointment_requests', function (Blueprint $table): void {
            $table->foreignId('doctor_user_id')->nullable()->after('clinic_id')->constrained('users')->nullOnDelete();
            $table->timestamp('checked_in_at')->nullable()->after('confirmed_at');
            $table->index(['organization_id', 'doctor_user_id', 'status'], 'ap_req_org_doctor_status_idx');
        });
    }

    public function down(): void
    {
        Schema::table('appointment_requests', function (Blueprint $table): void {
            $table->dropIndex('ap_req_org_doctor_status_idx');
            $table->dropConstrainedForeignId('doctor_user_id');
            $table->dropColumn('checked_in_at');
        });
    }
};
