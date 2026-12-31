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
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrganizationAccessController extends Controller
{
    public function index(Organization $organization): View
    {
        return view('organization.access', [
            'organization' => $organization,
            'users' => $organization->users()->join('roles', 'roles.id', '=', 'organization_user.role_id')
                ->select('users.*', 'roles.name as assigned_role_name', 'roles.key as assigned_role_key', 'organization_user.role_id as membership_role_id', 'organization_user.is_active as membership_active', 'organization_user.clinic_id as membership_clinic_id')
                ->withCount('organizations')
                ->orderBy('users.name')
                ->get(),
            'roles' => Role::where('organization_id', $organization->id)->with('permissions')->orderBy('name')->get(),
            'permissions' => Permission::orderBy('key')->get(),
        ]);
    }

    public function storeRole(Request $request, Organization $organization): RedirectResponse
    {
        $request->session()->flash('access_tab', 'add-role');
        abort_unless($request->user()->isOrganizationSuperAdmin($organization->id), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'key' => ['required', 'alpha_dash', 'max:100', 'not_in:super-admin', 'unique:roles,key,NULL,id,organization_id,'.$organization->id],
            'permissions' => ['array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        DB::transaction(function () use ($request, $organization, $data): void {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            abort_unless($request->user()->isOrganizationSuperAdmin($organization->id)
                && $request->user()->hasPermissionInOrganization('roles.manage', $organization->id), 403);
            $role = Role::create(['organization_id' => $organization->id, 'name' => $data['name'], 'key' => $data['key']]);
            $role->permissions()->sync($data['permissions'] ?? []);
            $this->audit($request, $organization, 'role.created', Role::class, $role->id, ['key' => $role->key]);
        });

        return back()->with('status', 'Role created.');
    }

    public function updateRole(Request $request, Organization $organization, Role $role): RedirectResponse
    {
        $request->session()->flash('access_tab', 'roles');
        abort_unless($role->organization_id === $organization->id, 404);
        abort_if(in_array($role->key, ['super-admin', 'patient'], true), 403, 'Super Admin and Patient access boundaries are protected.');
        abort_unless($request->user()->isOrganizationSuperAdmin($organization->id), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'permissions' => ['array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        DB::transaction(function () use ($request, $organization, $role, $data): void {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            abort_unless($request->user()->isOrganizationSuperAdmin($organization->id)
                && $request->user()->hasPermissionInOrganization('roles.manage', $organization->id), 403);
            $role = Role::whereKey($role->id)->where('organization_id', $organization->id)->lockForUpdate()->firstOrFail();
            abort_if(in_array($role->key, ['super-admin', 'patient'], true), 403);
            $before = $role->permissions()->pluck('permissions.id')->all();
            $role->update(['name' => $data['name']]);
            $role->permissions()->sync($data['permissions'] ?? []);
            $this->audit($request, $organization, 'role.permissions_updated', Role::class, $role->id, ['previous_permission_ids' => $before, 'permission_ids' => $data['permissions'] ?? []]);
        });

        return back()->with('status', 'Role permissions updated.');
    }

    public function storeUser(Request $request, Organization $organization): RedirectResponse
    {
        if (is_string($request->input('phone'))) {
            $request->merge(['phone' => preg_replace('/[\\s().-]+/', '', trim($request->input('phone')))]);
        }
        $request->session()->flash('access_tab', 'add-user');
        abort_unless($request->user()->isOrganizationSuperAdmin($organization->id), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'phone' => ['required', 'string', 'regex:/^\\+[1-9][0-9]{6,14}$/D'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'clinic_id' => ['nullable', 'integer'],
        ]);
        $role = Role::whereKey($data['role_id'])->where('organization_id', $organization->id)->firstOrFail();
        if ($role->key === 'patient') {
            throw ValidationException::withMessages([
                'role_id' => 'Use patient registration or link a patient profile to create patient portal access.',
            ]);
        }
        if ($role->key === 'super-admin') {
            abort_unless($request->user()->isOrganizationSuperAdmin($organization->id), 403);
            if (! empty($data['clinic_id'])) {
                throw ValidationException::withMessages([
                    'clinic_id' => 'Super Admin access is organization-wide and cannot be limited to one clinic.',
                ]);
            }
        }
        $clinicId = $data['clinic_id'] ?? null;
        if ($clinicId !== null) {
            $organization->clinics()->whereKey($clinicId)->firstOrFail();
        }

        DB::transaction(function () use ($request, $organization, $data, $role, $clinicId): void {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            abort_unless($request->user()->isOrganizationSuperAdmin($organization->id)
                && $request->user()->hasPermissionInOrganization('users.manage', $organization->id), 403);
            if ($role->key === 'doctor' && $clinicId) {
                $clinic = $organization->clinics()->whereKey($clinicId)->lockForUpdate()->firstOrFail();
                $limit = (int) data_get($clinic->settings, 'doctor_limit', 2);
                $current = $organization->users()->join('roles', 'roles.id', '=', 'organization_user.role_id')
                    ->where('roles.key', 'doctor')
                    ->where('organization_user.clinic_id', $clinicId)
                    ->where('organization_user.is_active', true)
                    ->count();
                abort_if($current >= $limit, 422, 'This clinic has reached its configured doctor capacity.');
            }

            $user = User::create([
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'phone' => $data['phone'],
                'password' => Hash::make($data['password']),
                'must_change_password' => true,
            ]);
            $organization->users()->attach($user, [
                'role_id' => $role->id,
                'clinic_id' => $clinicId,
                'is_active' => true,
            ]);
            $this->audit($request, $organization, 'user.created', User::class, $user->id, [
                'role_id' => $role->id,
                'clinic_id' => $clinicId,
            ]);
        }, 3);

        return back()->with('status', 'User added to the organization. Share the initial password securely.');
    }

    public function updateUser(Request $request, Organization $organization, User $user): RedirectResponse
    {
        if (is_string($request->input('phone'))) {
            $request->merge(['phone' => preg_replace('/[\\s().-]+/', '', trim($request->input('phone')))]);
        }
        $request->session()->flash('access_edit_user', $user->id);
        $request->session()->flash('access_tab', 'users');
        abort_unless($request->user()->isOrganizationSuperAdmin($organization->id), 403);
        abort_if($user->is($request->user()), 422, 'Use account security to manage your own account.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'phone' => ['required', 'string', 'regex:/^\\+[1-9][0-9]{6,14}$/D'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role_id' => ['required', 'integer'],
            'clinic_id' => ['nullable', 'integer'],
        ]);
        $membership = $organization->users()->whereKey($user->id)->firstOrFail();
        $role = Role::whereKey($data['role_id'])->where('organization_id', $organization->id)->firstOrFail();
        $clinicId = $data['clinic_id'] ?? null;
        $currentRole = Role::whereKey($membership->pivot->role_id)
            ->where('organization_id', $organization->id)
            ->firstOrFail();
        if ($currentRole->key === 'patient') {
            if ((int) $role->id !== (int) $currentRole->id
                || (int) $clinicId !== (int) ($membership->pivot->clinic_id ?? 0)) {
                throw ValidationException::withMessages([
                    'role_id' => 'Manage patient role and clinic access through the linked patient profile.',
                ]);
            }
        } elseif ($role->key === 'patient') {
            throw ValidationException::withMessages([
                'role_id' => 'Use patient registration or link a patient profile to create patient portal access.',
            ]);
        }
        if ($clinicId !== null) {
            $organization->clinics()->whereKey($clinicId)->where('status', 'active')->firstOrFail();
        }
        if ($role->key === 'super-admin') {
            abort_unless($request->user()->isOrganizationSuperAdmin($organization->id), 403);
            if ($clinicId !== null) {
                throw ValidationException::withMessages([
                    'clinic_id' => 'Super Admin access is organization-wide and cannot be limited to one clinic.',
                ]);
            }
        }

        DB::transaction(function () use ($request, $organization, $user, $role, $clinicId, $data): void {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            abort_unless($request->user()->isOrganizationSuperAdmin($organization->id)
                && $request->user()->hasPermissionInOrganization('users.manage', $organization->id), 403);
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $membership = $organization->users()->whereKey($user->id)->lockForUpdate()->firstOrFail()->pivot;
            $previousRole = Role::whereKey($membership->role_id)
                ->where('organization_id', $organization->id)
                ->firstOrFail();
            $newName = trim($data['name']);
            $newEmail = strtolower($data['email']);
            $identityChanged = $lockedUser->name !== $newName || $lockedUser->email !== $newEmail;
            if ($identityChanged && $lockedUser->organizations()->count() > 1) {
                throw ValidationException::withMessages([
                    'email' => 'This account is shared across organizations. Identity details must be changed through the central account process.',
                ]);
            }
            if ($previousRole->key === 'patient'
                && ((int) $role->id !== (int) $previousRole->id
                    || (int) $clinicId !== (int) ($membership->clinic_id ?? 0))) {
                throw ValidationException::withMessages([
                    'role_id' => 'Manage patient role and clinic access through the linked patient profile.',
                ]);
            }
            if ($previousRole->key !== 'patient' && $role->key === 'patient') {
                throw ValidationException::withMessages([
                    'role_id' => 'Use patient registration or link a patient profile to create patient portal access.',
                ]);
            }
            if ($previousRole->key === 'super-admin' && $role->key !== 'super-admin') {
                $this->ensureAnotherActiveSuperAdmin($organization, $user->id);
            }
            if ($role->key === 'doctor' && $clinicId
                && ! ((int) $membership->role_id === (int) $role->id
                    && (int) $membership->clinic_id === (int) $clinicId
                    && $membership->is_active)) {
                $clinic = $organization->clinics()->whereKey($clinicId)->lockForUpdate()->firstOrFail();
                $limit = (int) data_get($clinic->settings, 'doctor_limit', 2);
                $current = $organization->users()->join('roles', 'roles.id', '=', 'organization_user.role_id')
                    ->where('roles.key', 'doctor')
                    ->where('organization_user.clinic_id', $clinicId)
                    ->where('organization_user.is_active', true)
                    ->where('users.id', '<>', $user->id)
                    ->count();
                abort_if($current >= $limit, 422, 'This clinic has reached its configured doctor capacity.');
            }
            $organization->users()->updateExistingPivot($user->id, [
                'role_id' => $role->id,
                'clinic_id' => $clinicId,
                'updated_at' => now(),
            ]);
            $identityChanges = [];
            if ($lockedUser->phone !== $data['phone']) {
                abort_if($lockedUser->organizations()->count() > 1, 422, 'This phone belongs to an account shared across organizations.');
                $lockedUser->update(['phone' => $data['phone']]);
                DB::table('patients')->where('organization_id', $organization->id)->where('portal_user_id', $lockedUser->id)->update(['phone' => $data['phone'], 'updated_at' => now()]);
                $identityChanges[] = 'phone';
            }
            if ($identityChanged) {
                $emailChanged = $lockedUser->email !== $newEmail;
                $lockedUser->name = $newName;
                $lockedUser->email = $newEmail;
                if ($emailChanged) {
                    $lockedUser->email_verified_at = null;
                }
                $lockedUser->save();
                DB::table('patients')
                    ->where('organization_id', $organization->id)
                    ->where('portal_user_id', $lockedUser->id)
                    ->update(['full_name' => $newName, 'email' => $newEmail, 'updated_at' => now()]);
                $identityChanges = array_merge($identityChanges, ['name', 'email']);
            }
            $this->audit($request, $organization, 'user.membership_updated', User::class, $user->id, [
                'role_id' => $role->id,
                'clinic_id' => $clinicId,
                'identity_fields' => $identityChanges,
            ]);
        });

        return back()->with('status', 'User access updated. Existing clinical and financial history was retained.');
    }

    public function setUserStatus(Request $request, Organization $organization, User $user): RedirectResponse
    {
        $request->session()->flash('access_tab', 'users');
        abort_unless($request->user()->isOrganizationSuperAdmin($organization->id), 403);
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        abort_if($user->is($request->user()) && ! $data['is_active'], 422, 'You cannot deactivate your own account.');

        DB::transaction(function () use ($request, $organization, $user, $data): void {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            abort_unless($request->user()->isOrganizationSuperAdmin($organization->id)
                && $request->user()->hasPermissionInOrganization('users.manage', $organization->id), 403);
            $membership = $organization->users()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $role = Role::whereKey($membership->pivot->role_id)
                ->where('organization_id', $organization->id)
                ->firstOrFail();
            if ($role->key === 'super-admin' && ! $data['is_active']) {
                $this->ensureAnotherActiveSuperAdmin($organization, $user->id);
            }
            $organization->users()->updateExistingPivot($user->id, [
                'is_active' => $data['is_active'],
                'updated_at' => now(),
            ]);
            $this->audit($request, $organization, 'user.membership_status_changed', User::class, $user->id, [
                'is_active' => (bool) $data['is_active'],
            ]);
        });

        return back()->with('status', 'User membership updated.');
    }

    private function ensureAnotherActiveSuperAdmin(Organization $organization, int $exceptUserId): void
    {
        $remaining = DB::table('organization_user')
            ->join('roles', 'roles.id', '=', 'organization_user.role_id')
            ->where('organization_user.organization_id', $organization->id)
            ->where('organization_user.is_active', true)
            ->where('roles.organization_id', $organization->id)
            ->where('roles.key', 'super-admin')
            ->where('organization_user.user_id', '<>', $exceptUserId)
            ->count();
        abort_if($remaining === 0, 422, 'The organization must retain at least one active Super Admin.');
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
