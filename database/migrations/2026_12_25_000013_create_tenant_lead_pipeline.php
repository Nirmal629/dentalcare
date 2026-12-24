<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('clinic_id');
            $table->string('reference', 32);
            $table->string('full_name', 160);
            $table->string('email')->nullable();
            $table->string('phone', 32);
            $table->text('message');
            $table->string('source', 32)->default('website');
            $table->string('source_url', 2048)->nullable();
            $table->timestamp('contact_consent_at');
            $table->string('status', 20)->default('new');
            $table->unsignedBigInteger('assigned_to')->nullable();
            $table->unsignedBigInteger('selected_clinic_id')->nullable();
            $table->timestamp('last_contacted_at')->nullable();
            $table->timestamps();
            $table->unique('reference', 'leads_reference_uq');
            $table->unique(['organization_id', 'id'], 'leads_org_id_uq');
            $table->index(['organization_id', 'clinic_id', 'status', 'created_at'], 'leads_org_clinic_status_idx');
            $table->index(['organization_id', 'assigned_to', 'status'], 'leads_org_assignee_status_idx');
            $table->foreign(['organization_id', 'clinic_id'], 'leads_org_clinic_fk')->references(['organization_id', 'id'])->on('clinics')->cascadeOnDelete();
            $table->foreign(['organization_id', 'assigned_to'], 'leads_org_assignee_fk')->references(['organization_id', 'user_id'])->on('organization_user')->restrictOnDelete();
            $table->foreign(['organization_id', 'selected_clinic_id'], 'leads_selected_clinic_fk')->references(['organization_id', 'id'])->on('clinics')->restrictOnDelete();
        });

        Schema::create('lead_call_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('lead_id');
            $table->unsignedBigInteger('actor_user_id');
            $table->unsignedBigInteger('selected_clinic_id')->nullable();
            $table->string('outcome', 32);
            $table->text('notes')->nullable();
            $table->timestamp('called_at');
            $table->timestamps();
            $table->index(['organization_id', 'lead_id', 'called_at'], 'lead_calls_org_lead_time_idx');
            $table->foreign(['organization_id', 'lead_id'], 'lead_calls_org_lead_fk')->references(['organization_id', 'id'])->on('leads')->cascadeOnDelete();
            $table->foreign(['organization_id', 'actor_user_id'], 'lead_calls_org_actor_fk')->references(['organization_id', 'user_id'])->on('organization_user')->restrictOnDelete();
            $table->foreign(['organization_id', 'selected_clinic_id'], 'lead_calls_selected_clinic_fk')->references(['organization_id', 'id'])->on('clinics')->restrictOnDelete();
        });

        DB::table('permissions')->updateOrInsert(['key' => 'leads.view'], ['description' => 'View organization lead enquiries']);
        DB::table('permissions')->updateOrInsert(['key' => 'leads.manage'], ['description' => 'Assign leads and record follow-up calls']);
        $permissionIds = DB::table('permissions')->whereIn('key', ['leads.view', 'leads.manage'])->pluck('id', 'key');
        $roles = DB::table('roles')->whereIn('key', ['super-admin', 'lead-executive'])->get(['id']);
        foreach ($roles as $role) {
            DB::table('permission_role')->insertOrIgnore([
                ['role_id' => $role->id, 'permission_id' => $permissionIds['leads.view']],
                ['role_id' => $role->id, 'permission_id' => $permissionIds['leads.manage']],
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_call_logs');
        Schema::dropIfExists('leads');
        DB::table('permission_role')->whereIn('permission_id', DB::table('permissions')->whereIn('key', ['leads.view', 'leads.manage'])->select('id'))->delete();
        DB::table('permissions')->whereIn('key', ['leads.view', 'leads.manage'])->delete();
    }
};
