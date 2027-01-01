<?php

namespace App\Console\Commands;

use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SecurityAuditLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RepairWorkspaceRoleGrants extends Command
{
    protected $signature = 'rbac:repair-workspace-grants {organization}';

    protected $description = 'Restore built-in non-admin workspace grants and audit previous grants';

    public function handle(): int
    {
        $organization = Organization::where('slug', $this->argument('organization'))->firstOrFail();
        $grants = [
            'patient' => [],
            'doctor' => ['consultations.manage', 'seo.view', 'seo.manage'],
            'front-desk' => ['appointments.view', 'appointments.checkin', 'patients.view', 'patients.manage', 'payments.view', 'payments.collect', 'products.view', 'loyalty.view', 'loyalty.manage', 'messages.view', 'messages.manage'],
            'lead-executive' => ['leads.view', 'leads.manage'],
            'seo-executive' => ['seo.view', 'seo.manage', 'seo.propose'],
            'chartered-accountant' => ['payments.view', 'payments.export'],
        ];
        DB::transaction(function () use ($organization, $grants) {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            foreach (Role::where('organization_id', $organization->id)->where('is_system', true)->whereIn('key', array_keys($grants))->lockForUpdate()->get() as $role) {
                $before = $role->permissions()->pluck('permissions.key')->all();
                $ids = Permission::whereIn('key', $grants[$role->key])->pluck('id');
                $role->permissions()->sync($ids);
                SecurityAuditLog::create(['organization_id' => $organization->id, 'action' => 'rbac.builtin_grants_repaired', 'subject_type' => Role::class, 'subject_id' => (string) $role->id, 'metadata' => ['before' => $before, 'after' => $grants[$role->key], 'source' => 'authorized CLI repair']]);
                $this->info($role->key.': '.count($ids).' permissions');
            }
        });

        return self::SUCCESS;
    }
}
