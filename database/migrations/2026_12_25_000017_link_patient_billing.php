<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->unsignedBigInteger('portal_user_id')->nullable();
            $table->unique(['organization_id','clinic_id','portal_user_id'], 'patient_portal_unique');
            $table->foreign(['organization_id','portal_user_id'], 'patient_portal_member')
                ->references(['organization_id','user_id'])->on('organization_user')->restrictOnDelete();
        });
        Schema::table('appointment_requests', function (Blueprint $table) {
            $table->unsignedBigInteger('charge_paise')->nullable();
            $table->timestamp('charged_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('appointment_requests', fn (Blueprint $table) => $table->dropColumn(['charge_paise','charged_at']));
        Schema::table('patients', function (Blueprint $table) {
            $table->dropForeign('patient_portal_member');
            $table->dropUnique('patient_portal_unique');
            $table->dropColumn('portal_user_id');
        });
    }
};