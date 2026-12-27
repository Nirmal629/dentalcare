<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SecurityAuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrganizationAccessController extends Controller
{
    public function index(Organization $organization): View
    {
        return view('organization.access', [
            'organization' => $organization,
            'users' => $organization->users()->join('roles', 'roles.id', '=', 'organization_user.role_id')->select('users.*', 'roles.name as assigned_role_name', 'organization_user.is_active as membership_active', 'organization_user.clinic_id as membership_clinic_id')->orderBy('users.name')->get(),
            'roles' => Role::where('organization_id', $organization->id)->with('permissions')->orderBy('name')->get(),
            'permissions' => Permission::orderBy('key')->get(),
        ]);
    }

    public function storeRole(Request $request, Organization $organization): RedirectResponse
    {
        abort_unless($request->user()->isOrganizationSuperAdmin($organization->id), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'key' => ['required', 'alpha_dash', 'max:100', 'not_in:super-admin', 'unique:roles,key,NULL,id,organization_id,'.$organization->id],
            'permissions' => ['array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        DB::transaction(function () use ($request, $organization, $data): void {
            $role = Role::create(['organization_id' => $organization->id, 'name' => $data['name'], 'key' => $data['key']]);
            $role->permissions()->sync($data['permissions'] ?? []);
            $this->audit($request, $organization, 'role.created', Role::class, $role->id, ['key' => $role->key]);
        });

        return back()->with('status', 'Role created.');
    }

    public function updateRole(Request $request, Organization $organization, Role $role): RedirectResponse
    {
        abort_unless($role->organization_id === $organization->id && ! $role->is_system, 404);
        abort_unless($request->user()->isOrganizationSuperAdmin($organization->id), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'permissions' => ['array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        DB::transaction(function () use ($request, $organization, $role, $data): void {
            $role->update(['name' => $data['name']]);
            $role->permissions()->sync($data['permissions'] ?? []);
            $this->audit($request, $organization, 'role.permissions_updated', Role::class, $role->id, ['permission_ids' => $data['permissions'] ?? []]);
        });

        return back()->with('status', 'Role permissions updated.');
    }

    public function storeUser(Request $request, Organization $organization): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'clinic_id' => ['nullable', 'integer'],
        ]);
        $role = Role::whereKey($data['role_id'])->where('organization_id', $organization->id)->firstOrFail();
        if ($role->key === 'super-admin') {
            abort_unless($request->user()->isOrganizationSuperAdmin($organization->id), 403);
            if (! empty($data['clinic_id'])) {
                throw ValidationException::withMessages([
                    'clinic_id' => 'Super Admin access is organization-wide and cannot be limited to one clinic.',
                ]);
            }
        }
        if (! empty($data['clinic_id'])) $organization->clinics()->whereKey($data['clinic_id'])->firstOrFail();
        if ($role->key === 'doctor' && ! empty($data['clinic_id'])) {
            $limit = (int) data_get($organization->clinics()->whereKey($data['clinic_id'])->firstOrFail()->settings, 'doctor_limit', 2);
            $current = $organization->users()->join('roles', 'roles.id', '=', 'organization_user.role_id')
                ->where('roles.key', 'doctor')->where('organization_user.clinic_id', $data['clinic_id'])->where('organization_user.is_active', true)->count();
            abort_if($current >= $limit, 422, 'This clinic has reached its configured doctor capacity.');
        }

        DB::transaction(function () use ($request, $organization, $data, $role): void {
            $user = User::create(['name' => $data['name'], 'email' => strtolower($data['email']), 'password' => Hash::make($data['password']), 'must_change_password' => true]);
            $organization->users()->attach($user, ['role_id' => $role->id, 'clinic_id' => $data['clinic_id'] ?? null, 'is_active' => true]);
            $this->audit($request, $organization, 'user.created', User::class, $user->id, ['role_id' => $role->id, 'clinic_id' => $data['clinic_id'] ?? null]);
        });

        return back()->with('status', 'User added to the organization. Share the initial password securely.');
    }

    public function setUserStatus(Request $request, Organization $organization, User $user): RedirectResponse
    {
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        $membership = $organization->users()->whereKey($user->id)->firstOrFail();
        abort_if($user->is($request->user()) && ! $data['is_active'], 422, 'You cannot deactivate your own account.');
        if ($membership->pivot->role_id && Role::whereKey($membership->pivot->role_id)->where('key', 'super-admin')->exists()) {
            abort_unless($request->user()->isOrganizationSuperAdmin($organization->id), 403);
        }

        $organization->users()->updateExistingPivot($user->id, ['is_active' => $data['is_active']]);
        $this->audit($request, $organization, 'user.membership_status_changed', User::class, $user->id, ['is_active' => (bool) $data['is_active']]);

        return back()->with('status', 'User membership updated.');
    }

    private function audit(Request $request, Organization $organization, string $action, string $subjectType, int $subjectId, array $metadata): void
    {
        SecurityAuditLog::create([
            'organization_id' => $organization->id,
            'actor_user_id' => $request->user()->id,
            'action' => $action,
            'subject_type' => class_basename($subjectType),
            'subject_id' => (string) $subjectId,
            'metadata' => $metadata,
            'ip_address' => $request->ip(),
        ]);
    }
}
