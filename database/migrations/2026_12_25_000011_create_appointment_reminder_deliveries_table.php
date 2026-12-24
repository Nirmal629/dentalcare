<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_reminder_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('appointment_request_id')->constrained()->cascadeOnDelete();
            $table->string('reminder_type', 40);
            $table->string('channel', 20);
            $table->date('scheduled_for');
            $table->string('status', 20)->default('queued');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('last_attempt_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->string('last_error_code', 100)->nullable();
            $table->timestamps();
            $table->unique(['appointment_request_id', 'reminder_type', 'channel', 'scheduled_for'], 'ap_reminder_idempotency_uq');
            $table->index(['organization_id', 'status', 'scheduled_for'], 'ap_reminder_org_status_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_reminder_deliveries');
    }
};
