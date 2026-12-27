<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patient_orders', function (Blueprint $table): void {
            $table->unsignedSmallInteger('payment_attempts')->default(0);
            $table->unsignedSmallInteger('refund_attempts')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('patient_orders', function (Blueprint $table): void {
            $table->dropColumn(['payment_attempts', 'refund_attempts']);
        });
    }
};
