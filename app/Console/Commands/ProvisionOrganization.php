<?php

namespace App\Console\Commands;

use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ProvisionOrganization extends Command
{
    protected $signature = 'clinic:provision-organization {name} {slug} {admin-name} {admin-email}';
    protected $description = 'Create an organization and its first Super Admin account';

    public function handle(): int
    {
        $name = (string) $this->argument('name');
        $slug = Str::slug((string) $this->argument('slug'));
        $adminName = (string) $this->argument('admin-name');
        $email = strtolower((string) $this->argument('admin-email'));

        if ($slug === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Provide a valid organization slug and administrator email.');
            return self::INVALID;
        }
        if (Organization::where('slug', $slug)->exists() || User::where('email', $email)->exists()) {
            $this->error('The organization slug or administrator email is already in use.');
            return self::INVALID;
        }

        $password = (string) $this->secret('Initial administrator password (min 12 characters)');
        if (strlen($password) < 12 || $password !== $this->secret('Confirm password')) {
            $this->error('Password confirmation failed or password is too short.');
            return self::INVALID;
        }

        DB::transaction(function () use ($name, $slug, $adminName, $email, $password): void {
            $organization = Organization::create(['name' => $name, 'slug' => $slug]);
            $role = Role::create(['organization_id' => $organization->id, 'name' => 'Super Admin', 'key' => 'super-admin', 'is_system' => true]);
            $permissions = collect([
                ['key' => 'clinics.manage', 'description' => 'Create and update clinics in the organization'],
                ['key' => 'roles.manage', 'description' => 'Manage organization roles and permissions'],
                ['key' => 'users.manage', 'description' => 'Manage organization user memberships'],
                ['key' => 'audit.view', 'description' => 'View organization security audit records'],
                ['key' => 'appointments.view', 'description' => 'View and handle appointment requests'],
                ['key' => 'appointments.checkin', 'description' => 'Check in patients at the clinic'],
                ['key' => 'patients.view', 'description' => 'View patient profiles and appointment history'],
                ['key' => 'patients.manage', 'description' => 'Create patient profiles and link appointments'],
                ['key' => 'payments.view', 'description' => 'View visit receipts and daily totals'],
                ['key' => 'payments.export', 'description' => 'Export organization payment receipts'],
                ['key' => 'payments.collect', 'description' => 'Record cash received for a visit'],
                ['key' => 'products.view', 'description' => 'View product catalogue'],
                ['key' => 'products.manage', 'description' => 'Manage product catalogue'],
                ['key' => 'loyalty.view', 'description' => 'View loyalty balances'],
                ['key' => 'loyalty.manage', 'description' => 'Manage loyalty settings'],
                ['key' => 'leads.view', 'description' => 'View organization lead enquiries'],
                ['key' => 'leads.manage', 'description' => 'Assign leads and record follow-up calls'],
            ])->map(fn (array $permission) => Permission::firstOrCreate(['key' => $permission['key']], ['description' => $permission['description']])->id);
            $role->permissions()->sync($permissions);
            $user = User::create(['name' => $adminName, 'email' => $email, 'password' => Hash::make($password), 'must_change_password' => true]);
            $organization->users()->attach($user, ['role_id' => $role->id, 'is_active' => true]);
        });

        $this->info('Organization and initial Super Admin created. Sign in at /login.');
        return self::SUCCESS;
    }
}
