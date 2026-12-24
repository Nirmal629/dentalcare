<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointment_requests', function (Blueprint $table): void {
            $table->string('reminder_action', 20)->nullable()->after('request_type');
            $table->timestamp('reminder_action_at')->nullable()->after('reminder_action');
            $table->unsignedInteger('reminder_token_version')->default(0)->after('reminder_action_at');
            $table->index(['organization_id', 'request_type', 'status', 'preferred_date'], 'ap_req_reminder_schedule_idx');
        });
    }

    public function down(): void
    {
        Schema::table('appointment_requests', function (Blueprint $table): void {
            $table->dropIndex('ap_req_reminder_schedule_idx');
            $table->dropColumn(['reminder_action', 'reminder_action_at', 'reminder_token_version']);
        });
    }
};
