<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('visit_payments', function (Blueprint $table) {
            $table->unsignedBigInteger('provider_user_id')->nullable();
            $table->unsignedSmallInteger('provider_rate_bps')->nullable();
            $table->unsignedBigInteger('provider_share_paise')->nullable();
        });
    }
    public function down(): void
    {
        Schema::table('visit_payments', fn (Blueprint $table) => $table->dropColumn([
            'provider_user_id','provider_rate_bps','provider_share_paise',
        ]));
    }
};
