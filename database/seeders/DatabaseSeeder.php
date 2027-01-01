<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }
        DB::transaction(function () {
            $existingOrgId = DB::table('organizations')->where('slug', 'demo-endocare')->value('id');
            if ($existingOrgId) {
                foreach (config('permissions.catalog') as $permission) {
                    Permission::firstOrCreate(
                        ['key' => $permission['key']],
                        ['description' => $permission['description']],
                    );
                }
                $superAdminId = DB::table('users')->where('email', 'superadmin@demo.test')->value('id');
                $superAdminRoleId = DB::table('roles')
                    ->where(['organization_id' => $existingOrgId, 'key' => 'super-admin'])
                    ->value('id');
                if ($superAdminId && $superAdminRoleId) {
                    DB::table('organization_user')
                        ->where([
                            'organization_id' => $existingOrgId,
                            'user_id' => $superAdminId,
                            'role_id' => $superAdminRoleId,
                        ])
                        ->update(['clinic_id' => null, 'updated_at' => now()]);
                    $permissionId = DB::table('permissions')->where('key', 'integrations.manage')->value('id');
                    DB::table('permission_role')->insertOrIgnore([
                        'permission_id' => $permissionId,
                        'role_id' => $superAdminRoleId,
                    ]);
                }

                return;
            }
            $grants = [
                'front-desk' => ['appointments.view', 'appointments.checkin', 'patients.view', 'patients.manage', 'payments.view', 'payments.collect', 'products.view'],
                'doctor' => ['consultations.manage', 'editorial.view', 'editorial.draft'],
                'lead-executive' => ['leads.view', 'leads.manage'],
                'seo-executive' => ['seo.view', 'seo.manage', 'seo.propose'],
                'chartered-accountant' => ['payments.view', 'payments.export'],
                'patient' => [],
            ];
            foreach (config('permissions.catalog') as $permission) {
                Permission::firstOrCreate(
                    ['key' => $permission['key']],
                    ['description' => $permission['description']],
                );
            }
            $orgId = DB::table('organizations')->where('slug', 'demo-endocare')->value('id');
            if (! $orgId) {
                $orgId = DB::table('organizations')->insertGetId(['name' => 'Endocare Dental Demo', 'slug' => 'demo-endocare', 'status' => 'active', 'settings' => json_encode(['billing_timezone' => 'Asia/Kolkata']), 'created_at' => now(), 'updated_at' => now()]);
            }
            $clinicId = DB::table('clinics')->where(['organization_id' => $orgId, 'slug' => 'central-clinic'])->value('id');
            if (! $clinicId) {
                $clinicId = DB::table('clinics')->insertGetId(['organization_id' => $orgId, 'name' => 'Central Clinic', 'slug' => 'central-clinic', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
            }
            $permissionIds = DB::table('permissions')->pluck('id', 'key');
            $roleKeys = ['super-admin' => 'Super Admin', 'front-desk' => 'Front Desk', 'doctor' => 'Doctor', 'lead-executive' => 'Lead Executive', 'seo-executive' => 'SEO Executive', 'chartered-accountant' => 'Chartered Accountant', 'patient' => 'Patient'];
            $roles = [];
            foreach ($roleKeys as $key => $name) {
                $roles[$key] = DB::table('roles')->where(['organization_id' => $orgId, 'key' => $key])->value('id') ?: DB::table('roles')->insertGetId(['organization_id' => $orgId, 'name' => $name, 'key' => $key, 'is_system' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
            foreach ($roles as $key => $roleId) {
                foreach (($key === 'super-admin' ? $permissionIds : $permissionIds->filter(fn ($id, $permission) => in_array($permission, $grants[$key], true))) as $permissionId) {
                    DB::table('permission_role')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $permissionId]);
                }
            }
            $accounts = [['Super Admin Demo', 'superadmin@demo.test', 'super-admin'], ['Front Desk Demo', 'frontdesk@demo.test', 'front-desk'], ['Doctor Demo', 'doctor@demo.test', 'doctor'], ['Lead Executive Demo', 'leads@demo.test', 'lead-executive'], ['SEO Executive Demo', 'seo@demo.test', 'seo-executive'], ['Accountant Demo', 'accountant@demo.test', 'chartered-accountant'], ['Patient Demo', 'patient@demo.test', 'patient']];
            foreach ($accounts as [$name,$email,$role]) {
                $user = User::create(['email' => $email, 'name' => $name, 'password' => Hash::make(Str::password(32)), 'email_verified_at' => now()]);
                DB::table('organization_user')->updateOrInsert(['organization_id' => $orgId, 'user_id' => $user->id], ['role_id' => $roles[$role], 'clinic_id' => $role === 'super-admin' ? null : $clinicId, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
            $patientId = DB::table('patients')->where(['organization_id' => $orgId, 'patient_number' => 'DEMO-0001'])->value('id');
            if (! $patientId) {
                $patientId = DB::table('patients')->insertGetId(['organization_id' => $orgId, 'clinic_id' => $clinicId, 'patient_number' => 'DEMO-0001', 'portal_user_id' => User::where('email', 'patient@demo.test')->value('id'), 'full_name' => 'Demo Patient', 'phone' => '9999999999', 'email' => 'patient@demo.test', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
            }
            if (! DB::table('appointment_requests')->where('reference', 'DEMO-APPT-0001')->exists()) {
                DB::table('appointment_requests')->insert(['organization_id' => $orgId, 'clinic_id' => $clinicId, 'patient_id' => $patientId, 'reference' => 'DEMO-APPT-0001', 'patient_name' => 'Demo Patient', 'patient_email' => 'patient@demo.test', 'patient_phone' => '9999999999', 'service_key' => 'preventive-dentistry', 'preferred_date' => now()->toDateString(), 'preferred_time' => '10:00', 'status' => 'confirmed', 'contact_consent_at' => now(), 'confirmed_at' => now(), 'handled_by' => User::where('email', 'frontdesk@demo.test')->value('id'), 'doctor_user_id' => User::where('email', 'doctor@demo.test')->value('id'), 'created_at' => now(), 'updated_at' => now()]);
            }
            if (Schema::hasTable('products')) {
                DB::table('products')->updateOrInsert(['organization_id' => $orgId, 'sku' => 'DEMO-BRUSH'], ['name' => 'Demo Care Brush', 'price_paise' => 12500, 'is_available' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
        });
    }
}
