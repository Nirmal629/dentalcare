@extends('dashboard.layout')
@section('title', 'Users & roles')
@section('heading', 'Users and roles')
@section('intro', 'Manage who can access this organization and which actions their role allows.')
@section('content')
@php
    $canManageUsers = auth()->user()->isOrganizationSuperAdmin($organization->id);
    $canManageRoles = $canManageUsers && auth()->user()->hasPermissionInOrganization('roles.manage', $organization->id);
    $accessTabs = ['users' => 'User List', 'roles' => 'Role profiles'];
    if ($canManageUsers) $accessTabs['add-user'] = 'Add user';
    if ($canManageRoles) $accessTabs['add-role'] = 'Create role';
    $accessTab = session('access_tab', request('tab', 'users'));
    $accessTab = is_string($accessTab) && isset($accessTabs[$accessTab]) ? $accessTab : 'users';
$directory = $users->filter(fn($member) => (!request('role') || (string)$member->membership_role_id === (string)request('role')) && (!request('search') || str_contains(mb_strtolower($member->name.' '.$member->email.' '.$member->phone), mb_strtolower((string)request('search')))))->values();
    $directoryPage = new \Illuminate\Pagination\LengthAwarePaginator($directory->forPage(\Illuminate\Pagination\Paginator::resolveCurrentPage(),10), $directory->count(), 10, \Illuminate\Pagination\Paginator::resolveCurrentPage(), ['path'=>request()->url(),'query'=>request()->query()]);
@endphp
<div class="access-settings">
<nav class="access-tabs" aria-label="User and role settings">
@foreach($accessTabs as $tabKey => $tabName)
<a id="access-tab-{{ $tabKey }}" href="{{ request()->fullUrlWithQuery(['tab'=>$tabKey]) }}" aria-controls="access-panel-{{ $tabKey }}" @if($accessTab === $tabKey) aria-current="page" @endif>{{ $tabName }}</a>
@endforeach
</nav>
@if(session('status'))<div class="workspace-success dashboard-alert" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="workspace-error dashboard-alert" role="alert">{{ $errors->first() }}</div>@endif

@if($canManageUsers)
<div class="admin-form-grid">
    @if($canManageRoles)
    <section class="dashboard-card admin-card access-panel" id="access-panel-add-role" aria-labelledby="access-tab-add-role" @if($accessTab !== 'add-role') hidden @endif><div class="dashboard-card-heading"><div><p class="eyebrow">Access control</p><h2>Create a role</h2></div></div><p class="admin-card-intro">Start with a clear name, then grant only the actions this role needs.</p>
        <form class="admin-form" method="post" action="{{ route('organization.access.roles.store', $organization->slug) }}">@csrf
            <div class="admin-field-grid"><label>Role name<input name="name" required maxlength="100" placeholder="For example, Clinic manager"></label><label>Role key<input name="key" required pattern="[A-Za-z0-9_-]+" maxlength="100" placeholder="clinic-manager"></label></div>
            <fieldset class="permission-options"><legend>Permissions</legend><div class="permission-grid">@foreach($permissions as $permission)<label><input type="checkbox" name="permissions[]" value="{{ $permission->id }}"><span><strong>{{ str_replace('.', ' · ', $permission->key) }}</strong><small>{{ $permission->description }}</small></span></label>@endforeach</div></fieldset>
            <button class="button button-primary" type="submit">Create role</button>
        </form>
    </section>
    @endif
    <section class="dashboard-card admin-card access-panel" id="access-panel-add-user" aria-labelledby="access-tab-add-user" @if($accessTab !== 'add-user') hidden @endif><div class="dashboard-card-heading"><div><p class="eyebrow">Team access</p><h2>Add a team member</h2></div></div><p class="admin-card-intro">The new account must change its initial password at first sign-in.</p>
        <form class="admin-form" method="post" action="{{ route('organization.access.users.store', $organization->slug) }}">@csrf
            <div class="admin-field-grid"><label>Full name<input name="name" required maxlength="160" autocomplete="name"></label><label>Email address<input name="email" type="email" required maxlength="255" autocomplete="email"></label><label>Phone with country code<input name="phone" type="tel" required maxlength="25" autocomplete="tel" placeholder="+91 9876543210"></label><label>Initial password<input name="password" type="password" minlength="12" required autocomplete="new-password"></label><label>Confirm password<input name="password_confirmation" type="password" minlength="12" required autocomplete="new-password"></label><label>Role<select name="role_id" required>@foreach($roles->where('key', '<>', 'patient') as $role)<option value="{{ $role->id }}">{{ $role->name }}</option>@endforeach</select></label><label>Clinic scope<select name="clinic_id"><option value="">All organization clinics</option>@foreach($organization->clinics()->where('status', 'active')->orderBy('name')->get() as $clinic)<option value="{{ $clinic->id }}">{{ $clinic->name }}</option>@endforeach</select></label></div>
            <button class="button button-primary" type="submit">Add team member</button>
        </form>
        <p class="workspace-note">Each clinic supports two active doctor memberships by default. Configure a different doctor_limit in the clinic settings when your approved staffing plan requires it.</p>
    </section>
</div>
@else
<p class="workspace-note">Only an organization Super Admin can change users and roles.</p>
@endif

<section class="dashboard-card admin-section access-panel" id="access-panel-roles" aria-labelledby="access-tab-roles" @if($accessTab !== 'roles') hidden @endif><div class="dashboard-card-heading"><div><p class="eyebrow">Role configuration</p><h2>Roles and permissions</h2></div><span class="admin-count">{{ $roles->count() }} roles</span></div><div class="access-role-list">
    @forelse($roles as $role)<details class="admin-role-card" name="access-role"><summary><span><strong>{{ $role->name }}</strong><small>{{ in_array($role->key, ['super-admin','patient'],true) ? 'Protected access boundary' : $role->key }}</small></span><span class="role-permission-count">{{ $role->permissions->count() }} permissions</span></summary>
        <div class="access-assigned">
            <h3>Assigned users</h3>
            <div class="access-user-tags">
            @forelse($users->where('membership_role_id', $role->id) as $member)
                <a href="{{ route('organization.access.index', [$organization->slug, 'tab'=>'users', 'search'=>$member->email]) }}">{{ $member->name }} @if(!$member->membership_active)<small>Inactive</small>@endif</a>
            @empty<p>No users assigned yet.</p>@endforelse
            </div>
            <p>Open User List → Edit user to change a team member’s role.</p>
        </div>
        <button type="button" class="access-icon" data-edit-role="{{ $role->id }}" title="{{ $canManageRoles && !in_array($role->key,['super-admin','patient'],true) ? 'Edit permissions' : 'View permissions' }}" aria-label="Permissions for {{ $role->name }}"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 4 5 5M4 20l5-1L20 8a2 2 0 0 0-5-5L4 14l-1 7Z"/></svg></button>
        <dialog class="desk-dialog access-role-dialog" id="edit-role-{{ $role->id }}" aria-labelledby="role-title-{{ $role->id }}">
        <header><h2 id="role-title-{{ $role->id }}">{{ $role->name }} permissions</h2><button  type="button" data-close aria-label="Close permissions" title="Close" title="Close"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button></header>
        <form class="admin-form role-editor" method="post" action="{{ route('organization.access.roles.update', [$organization->slug, $role->id]) }}">@csrf @method('put')
            <label>Role name<input name="name" value="{{ $role->name }}" required maxlength="100" @disabled(in_array($role->key,['super-admin','patient'],true) || ! $canManageRoles)></label>
            <fieldset class="permission-options"><legend>Granted permissions</legend><div class="permission-grid">@foreach($permissions as $permission)<label><input type="checkbox" name="permissions[]" value="{{ $permission->id }}" @checked($role->permissions->contains('id', $permission->id)) @disabled(in_array($role->key,['super-admin','patient'],true) || ! $canManageRoles)><span><strong>{{ str_replace('.', ' · ', $permission->key) }}</strong><small>{{ $permission->description }}</small></span></label>@endforeach</div></fieldset>
            @if(in_array($role->key,['super-admin','patient'],true))<p class="workspace-note">Super Admin and Patient access boundaries are protected.</p>@elseif($canManageRoles)<button class="button button-secondary" type="submit">Save role permissions</button>@endif
        </form>
        </dialog>
    </details>@empty<p class="admin-empty">No roles configured yet.</p>@endforelse
</div></section>

<section class="dashboard-card admin-section access-panel" id="access-panel-users" aria-labelledby="access-tab-users" @if($accessTab !== 'users') hidden @endif><div class="dashboard-card-heading"><div><p class="eyebrow">Organization directory</p><h2>Team members</h2></div><span class="admin-count">{{ $users->count() }} accounts</span></div>
    <form method="get" class="access-filters"><input type="hidden" name="tab" value="users"><label>Search users<input name="search" value="{{ request('search') }}" placeholder="Name, email or phone"></label><label>Role<select name="role"><option value="">All roles</option>@foreach($roles as $filterRole)<option value="{{ $filterRole->id }}" @selected((string)request('role')===(string)$filterRole->id)>{{ $filterRole->name }}</option>@endforeach</select></label><button type="submit">Filter</button><a href="{{ route('organization.access.index', $organization->slug) }}">Clear</a></form>
    <div class="audit-table-wrap"><table class="audit-table admin-table"><thead><tr><th>Member</th><th>Role</th><th>Clinic scope</th><th>Status</th><th class="table-actions">Action</th></tr></thead><tbody>
    @forelse($directoryPage as $user)
        <tr>
            <td><strong>{{ $user->name }}</strong><small>{{ $user->email }}</small><small>{{ $user->phone ?: 'Phone required' }}</small></td>
            <td>{{ $user->assigned_role_name }}</td>
            <td>{{ $user->membership_clinic_id ? ($organization->clinics->firstWhere('id', $user->membership_clinic_id)?->name ?? 'Clinic') : 'All clinics' }}</td>
            <td><span class="admin-status {{ $user->membership_active ? 'is-active' : 'is-inactive' }}">{{ $user->membership_active ? 'Active' : 'Inactive' }}</span></td>
            <td class="table-actions">
                @if($canManageUsers && ! $user->is(auth()->user()))
                    <button type="button" class="access-icon" data-edit-account="{{ $user->id }}" aria-label="Edit {{ $user->name }}" title="Edit user"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 4 5 5M4 20l5-1L20 8a2 2 0 0 0-5-5L4 14l-1 7Z"/></svg></button>
                    <dialog class="desk-dialog access-edit-dialog" id="edit-account-{{ $user->id }}" aria-labelledby="edit-account-title-{{ $user->id }}" @if($errors->any() && (int)session('access_edit_user') === (int)$user->id) data-account-reopen @endif>
                        @php($editingThisUser = $errors->any() && (int)session('access_edit_user') === (int)$user->id)
<header><div><h2 id="edit-account-title-{{ $user->id }}">Edit user</h2><p>{{ $user->name }}</p></div><button  type="button" class="access-icon" data-close aria-label="Close edit user" title="Close" title="Close"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button></header>
                        @if($errors->any() && (int)session('access_edit_user') === (int)$user->id)<p role="alert">{{ $errors->first() }}</p>@endif
                        <form class="admin-form" method="post" action="{{ route('organization.access.users.update', [$organization->slug, $user->id]) }}">
                            @csrf @method('put')
                            <label>Full name<input name="name" value="{{ $editingThisUser ? old('name', $user->name) : $user->name }}" required maxlength="160" @readonly($user->organizations_count > 1)></label>
                            <label>Email address<input name="email" type="email" value="{{ $editingThisUser ? old('email', $user->email) : $user->email }}" required maxlength="255" @readonly($user->organizations_count > 1)></label>
                            <label>Phone with country code<input name="phone" type="tel" required maxlength="25" autocomplete="tel" placeholder="+91 9876543210" value="{{ $editingThisUser ? old('phone', $user->phone) : $user->phone }}" @readonly($user->organizations_count > 1)></label>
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
                                        <option value="{{ $role->id }}" @selected((int) ($editingThisUser ? old('role_id', $user->membership_role_id) : $user->membership_role_id) === (int) $role->id)>{{ $role->name }}</option>
                                    @endforeach
                                </select></label>
                                <label>Clinic scope<select name="clinic_id">
                                    <option value="">All organization clinics</option>
                                    @foreach($organization->clinics()->where('status', 'active')->orderBy('name')->get() as $clinic)
                                        <option value="{{ $clinic->id }}" @selected((int) ($editingThisUser ? old('clinic_id', $user->membership_clinic_id) : $user->membership_clinic_id) === (int) $clinic->id)>{{ $clinic->name }}</option>
                                    @endforeach
                                </select></label>
                            @endif
                            <footer><button type="button" class="button button-small button-quiet" data-close>Cancel</button><button class="button button-small button-secondary" type="submit">Update user</button></footer>
                        </form>
                    </dialog>
                    <form method="post" action="{{ route('organization.access.users.status', [$organization->slug, $user->id]) }}">
                        @csrf @method('put')
                        <input type="hidden" name="is_active" value="{{ $user->membership_active ? 0 : 1 }}">
                        <button class="access-icon {{ $user->membership_active ? 'access-danger' : '' }}" type="submit" aria-label="{{ $user->membership_active ? 'Deactivate' : 'Activate' }} {{ $user->name }}" title="{{ $user->membership_active ? 'Deactivate user' : 'Activate user' }}"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true">@if($user->membership_active)<circle cx="12" cy="12" r="8"/><path d="m6 6 12 12"/>@else<use href="#icon-check"/>@endif</svg></button>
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
    {{ $directoryPage->links() }}
    <p class="workspace-note">Deactivation removes this organization's sign-in access while retaining the account and its clinical, financial and audit history. Account deletion is intentionally unavailable for records with historical references.</p>
</section>
</div>
@endsection
