@extends('dashboard.layout')
@section('title', 'Users & roles')
@section('heading', 'Users and roles')
@section('intro', 'Manage who can access this organization and which actions their role allows.')
@section('content')
@php
    $canManageUsers = auth()->user()->isOrganizationSuperAdmin($organization->id);
    $canManageRoles = $canManageUsers && auth()->user()->hasPermissionInOrganization('roles.manage', $organization->id);
@endphp
@if(session('status'))<div class="workspace-success dashboard-alert" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="workspace-error dashboard-alert" role="alert">{{ $errors->first() }}</div>@endif
<div class="dashboard-metrics admin-metrics"><article><span>Organization members</span><strong>{{ $users->count() }}</strong><small>Active and inactive accounts</small></article><article><span>Configured roles</span><strong>{{ $roles->count() }}</strong><small>Permission sets</small></article><article><span>Available permissions</span><strong>{{ $permissions->count() }}</strong><small>Actions you can grant</small></article></div>

@if($canManageUsers)
<div class="admin-form-grid">
    @if($canManageRoles)
    <section class="dashboard-card admin-card"><div class="dashboard-card-heading"><div><p class="eyebrow">Access control</p><h2>Create a role</h2></div></div><p class="admin-card-intro">Start with a clear name, then grant only the actions this role needs.</p>
        <form class="admin-form" method="post" action="{{ route('organization.access.roles.store', $organization->slug) }}">@csrf
            <div class="admin-field-grid"><label>Role name<input name="name" required maxlength="100" placeholder="For example, Clinic manager"></label><label>Role key<input name="key" required pattern="[A-Za-z0-9_-]+" maxlength="100" placeholder="clinic-manager"></label></div>
            <fieldset class="permission-options"><legend>Permissions</legend><div class="permission-grid">@foreach($permissions as $permission)<label><input type="checkbox" name="permissions[]" value="{{ $permission->id }}"><span><strong>{{ str_replace('.', ' · ', $permission->key) }}</strong><small>{{ $permission->description }}</small></span></label>@endforeach</div></fieldset>
            <button class="button button-primary" type="submit">Create role</button>
        </form>
    </section>
    @endif
    <section class="dashboard-card admin-card"><div class="dashboard-card-heading"><div><p class="eyebrow">Team access</p><h2>Add a team member</h2></div></div><p class="admin-card-intro">The new account must change its initial password at first sign-in.</p>
        <form class="admin-form" method="post" action="{{ route('organization.access.users.store', $organization->slug) }}">@csrf
            <div class="admin-field-grid"><label>Full name<input name="name" required maxlength="160" autocomplete="name"></label><label>Email address<input name="email" type="email" required maxlength="255" autocomplete="email"></label><label>Initial password<input name="password" type="password" minlength="12" required autocomplete="new-password"></label><label>Confirm password<input name="password_confirmation" type="password" minlength="12" required autocomplete="new-password"></label><label>Role<select name="role_id" required>@foreach($roles->where('key', '<>', 'patient') as $role)<option value="{{ $role->id }}">{{ $role->name }}</option>@endforeach</select></label><label>Clinic scope<select name="clinic_id"><option value="">All organization clinics</option>@foreach($organization->clinics()->where('status', 'active')->orderBy('name')->get() as $clinic)<option value="{{ $clinic->id }}">{{ $clinic->name }}</option>@endforeach</select></label></div>
            <button class="button button-primary" type="submit">Add team member</button>
        </form>
        <p class="workspace-note">Each clinic supports two active doctor memberships by default. Configure a different doctor_limit in the clinic settings when your approved staffing plan requires it.</p>
    </section>
</div>
@else
<p class="workspace-note">Only an organization Super Admin can change users and roles.</p>
@endif

<section class="dashboard-card admin-section"><div class="dashboard-card-heading"><div><p class="eyebrow">Role configuration</p><h2>Roles and permissions</h2></div><span class="admin-count">{{ $roles->count() }} roles</span></div><div class="role-grid">
    @forelse($roles as $role)<details class="admin-role-card" @if($role->is_system) open @endif><summary><span><strong>{{ $role->name }}</strong><small>{{ $role->is_system ? 'Protected system role' : $role->key }}</small></span><span class="role-permission-count">{{ $role->permissions->count() }} permissions</span></summary>
        <form class="admin-form role-editor" method="post" action="{{ route('organization.access.roles.update', [$organization->slug, $role->id]) }}">@csrf @method('put')
            <label>Role name<input name="name" value="{{ $role->name }}" required maxlength="100" @disabled($role->is_system || ! $canManageRoles)></label>
            <fieldset class="permission-options"><legend>Granted permissions</legend><div class="permission-grid">@foreach($permissions as $permission)<label><input type="checkbox" name="permissions[]" value="{{ $permission->id }}" @checked($role->permissions->contains('id', $permission->id)) @disabled($role->is_system || ! $canManageRoles)><span><strong>{{ str_replace('.', ' · ', $permission->key) }}</strong><small>{{ $permission->description }}</small></span></label>@endforeach</div></fieldset>
            @if($role->is_system)<p class="workspace-note">This role is protected and cannot be changed here.</p>@elseif($canManageRoles)<button class="button button-secondary" type="submit">Save role permissions</button>@endif
        </form>
    </details>@empty<p class="admin-empty">No roles configured yet.</p>@endforelse
</div></section>

<section class="dashboard-card admin-section"><div class="dashboard-card-heading"><div><p class="eyebrow">Organization directory</p><h2>Team members</h2></div><span class="admin-count">{{ $users->count() }} accounts</span></div>
    <div class="audit-table-wrap"><table class="audit-table admin-table"><thead><tr><th>Member</th><th>Role</th><th>Clinic scope</th><th>Status</th><th class="table-actions">Action</th></tr></thead><tbody>
    @forelse($users as $user)
        <tr>
            <td><strong>{{ $user->name }}</strong><small>{{ $user->email }}</small></td>
            <td>{{ $user->assigned_role_name }}</td>
            <td>{{ $user->membership_clinic_id ? ($organization->clinics->firstWhere('id', $user->membership_clinic_id)?->name ?? 'Clinic') : 'All clinics' }}</td>
            <td><span class="admin-status {{ $user->membership_active ? 'is-active' : 'is-inactive' }}">{{ $user->membership_active ? 'Active' : 'Inactive' }}</span></td>
            <td class="table-actions">
                @if($canManageUsers && ! $user->is(auth()->user()))
                    <details>
                        <summary>Edit user</summary>
                        <form class="admin-form" method="post" action="{{ route('organization.access.users.update', [$organization->slug, $user->id]) }}">
                            @csrf @method('put')
                            <label>Full name<input name="name" value="{{ $user->name }}" required maxlength="160" @readonly($user->organizations_count > 1)></label>
                            <label>Email address<input name="email" type="email" value="{{ $user->email }}" required maxlength="255" @readonly($user->organizations_count > 1)></label>
                            @if($user->organizations_count > 1)
                                <p class="workspace-note">These account details are shared across organizations and cannot be changed here.</p>
                            @endif
                            @if($user->assigned_role_key === 'patient')
                                <input type="hidden" name="role_id" value="{{ $user->membership_role_id }}">
                                <input type="hidden" name="clinic_id" value="{{ $user->membership_clinic_id }}">
                                <p class="workspace-note">Patient role and clinic access are managed through the linked patient profile.</p>
                            @else
                                <label>Role<select name="role_id" required>
                                    @foreach($roles->where('key', '<>', 'patient') as $role)
                                        <option value="{{ $role->id }}" @selected((int) $user->membership_role_id === (int) $role->id)>{{ $role->name }}</option>
                                    @endforeach
                                </select></label>
                                <label>Clinic scope<select name="clinic_id">
                                    <option value="">All organization clinics</option>
                                    @foreach($organization->clinics()->where('status', 'active')->orderBy('name')->get() as $clinic)
                                        <option value="{{ $clinic->id }}" @selected((int) $user->membership_clinic_id === (int) $clinic->id)>{{ $clinic->name }}</option>
                                    @endforeach
                                </select></label>
                            @endif
                            <button class="button button-small button-secondary" type="submit">Save user</button>
                        </form>
                    </details>
                    <form method="post" action="{{ route('organization.access.users.status', [$organization->slug, $user->id]) }}">
                        @csrf @method('put')
                        <input type="hidden" name="is_active" value="{{ $user->membership_active ? 0 : 1 }}">
                        <button class="button button-small {{ $user->membership_active ? 'button-quiet' : 'button-secondary' }}" type="submit">{{ $user->membership_active ? 'Deactivate' : 'Activate' }}</button>
                    </form>
                @elseif($user->is(auth()->user()))
                    <span>Signed-in account</span>
                @else
                    <span>Read only</span>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="5" class="admin-empty">No users configured.</td></tr>
    @endforelse
    </tbody></table></div>
    <p class="workspace-note">Deactivation removes this organization's sign-in access while retaining the account and its clinical, financial and audit history. Account deletion is intentionally unavailable for records with historical references.</p>
</section>
@endsection
