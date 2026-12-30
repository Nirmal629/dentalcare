<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_day_closings', function (Blueprint $table): void {
            $table->bigInteger('combined_paise')->default(0)->change();
        });
    }

    public function down(): void
    {
        if (DB::table('payment_day_closings')->where('combined_paise', '<', 0)->exists()) {
            throw new RuntimeException('Cannot restore unsigned payment totals while negative closing balances exist.');
        }

        Schema::table('payment_day_closings', function (Blueprint $table): void {
            $table->unsignedBigInteger('combined_paise')->default(0)->change();
        });
    }
};
