<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('appointment_requests', fn (Blueprint $t) => $t->unique(['organization_id','clinic_id','patient_id','id'], 'visit_payment_scope'));
        Schema::create('visit_payments', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('organization_id');
            $t->unsignedBigInteger('clinic_id');
            $t->unsignedBigInteger('patient_id');
            $t->unsignedBigInteger('appointment_request_id')->unique();
            $t->unsignedBigInteger('recorded_by');
            $t->uuid('receipt')->unique();
            $t->string('patient_name');
            $t->string('clinic_name');
            $t->string('slot');
            $t->string('channel', 24);
            $t->string('account');
            $t->unsignedBigInteger('amount_paise');
            $t->dateTime('paid_at');
            $t->index(['organization_id','paid_at']);
            $t->foreign(['organization_id','clinic_id','patient_id','appointment_request_id'], 'payment_visit_fk')
                ->references(['organization_id','clinic_id','patient_id','id'])->on('appointment_requests')->restrictOnDelete();
            $t->foreign(['organization_id','recorded_by'], 'payment_actor_fk')->references(['organization_id','user_id'])->on('organization_user')->restrictOnDelete();
        });
        foreach (['payments.view' => 'View visit receipts and daily totals', 'payments.collect' => 'Record cash received for a visit'] as $key => $description) {
            DB::table('permissions')->updateOrInsert(compact('key'), compact('description'));
            $id = DB::table('permissions')->where('key', $key)->value('id');
            foreach (DB::table('roles')->whereIn('key', ['super-admin','front-desk'])->pluck('id') as $role) {
                DB::table('permission_role')->insertOrIgnore(['permission_id' => $id, 'role_id' => $role]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('visit_payments');
        Schema::table('appointment_requests', fn (Blueprint $t) => $t->dropUnique('visit_payment_scope'));
        DB::table('permissions')->whereIn('key', ['payments.view','payments.collect'])->delete();
    }
};