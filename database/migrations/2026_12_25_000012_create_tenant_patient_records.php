<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('clinic_id')->constrained()->restrictOnDelete();
            $table->string('patient_number', 24);
            $table->string('full_name', 160);
            $table->string('phone', 32);
            $table->string('email')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->unique(['organization_id', 'patient_number'], 'patients_org_number_uq');
            $table->unique(['organization_id', 'clinic_id', 'id'], 'patients_org_clinic_id_uq');
            $table->index(['organization_id', 'clinic_id', 'full_name'], 'patients_org_clinic_name_idx');
            $table->index(['organization_id', 'clinic_id', 'phone'], 'patients_org_clinic_phone_idx');
        });

        Schema::table('appointment_requests', function (Blueprint $table): void {
            $table->unsignedBigInteger('patient_id')->nullable()->after('clinic_id');
            $table->index(['organization_id', 'patient_id', 'preferred_date'], 'ap_req_patient_history_idx');
            $table->foreign(['organization_id', 'clinic_id', 'patient_id'], 'ap_req_patient_tenant_fk')
                ->references(['organization_id', 'clinic_id', 'id'])
                ->on('patients')
                ->restrictOnDelete();
        });

        DB::table('permissions')->updateOrInsert(['key' => 'patients.view'], ['description' => 'View patient profiles and appointment history']);
        DB::table('permissions')->updateOrInsert(['key' => 'patients.manage'], ['description' => 'Create patient profiles and link appointments']);

        $permissionIds = DB::table('permissions')->whereIn('key', ['patients.view', 'patients.manage'])->pluck('id', 'key');
        $roles = DB::table('roles')->whereIn('key', ['super-admin', 'front-desk'])->get(['id', 'key']);
        foreach ($roles as $role) {
            DB::table('permission_role')->insertOrIgnore([
                ['role_id' => $role->id, 'permission_id' => $permissionIds['patients.view']],
                ['role_id' => $role->id, 'permission_id' => $permissionIds['patients.manage']],
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('appointment_requests', function (Blueprint $table): void {
            $table->dropForeign('ap_req_patient_tenant_fk');
            $table->dropIndex('ap_req_patient_history_idx');
            $table->dropColumn('patient_id');
        });

        Schema::dropIfExists('patients');
        DB::table('permission_role')->whereIn('permission_id', DB::table('permissions')->whereIn('key', ['patients.view', 'patients.manage'])->select('id'))->delete();
        DB::table('permissions')->whereIn('key', ['patients.view', 'patients.manage'])->delete();
    }
};
