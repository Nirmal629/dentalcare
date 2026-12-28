<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointment_requests', function (Blueprint $table): void {
            $table->unsignedSmallInteger('booking_duration_minutes')->nullable();
            $table->string('booking_timezone', 64)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('appointment_requests', function (Blueprint $table): void {
            $table->dropColumn(['booking_duration_minutes', 'booking_timezone']);
        });
    }
};
