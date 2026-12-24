<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\LeadCallLog;
use App\Models\Organization;
use App\Models\Role;
use App\Models\SecurityAuditLog;
use App\Models\User;
use App\Notifications\LeadAssigned;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrganizationLeadController extends Controller
{
    public function index(Request $request, Organization $organization): View
    {
        $membership = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot;
        $leads = $this->scopedLeads($request, $organization, (int) $membership->clinic_id);
        $canManageLeads = $request->user()->hasPermissionInOrganization('leads.manage', $organization->id);
        $assignees = $canManageLeads ? $organization->users()->join('roles', 'roles.id', '=', 'organization_user.role_id')
            ->where('roles.key', 'lead-executive')->where('organization_user.is_active', true)
            ->when(! $request->user()->isOrganizationSuperAdmin($organization->id), fn ($query) => $query->where('users.id', $request->user()->id))
            ->when($membership->clinic_id, fn ($query) => $query->where(fn ($scope) => $scope->whereNull('organization_user.clinic_id')->orWhere('organization_user.clinic_id', $membership->clinic_id)))
            ->select('users.id', 'users.name')->orderBy('users.name')->get() : collect();

        return view('organization.leads.index', [
            'organization' => $organization,
            'leads' => $leads->with(['clinic', 'assignee', 'selectedClinic'])->latest()->paginate(25)->withQueryString(),
            'assignees' => $assignees,
            'canManageLeads' => $canManageLeads,
            'isSuperAdmin' => $request->user()->isOrganizationSuperAdmin($organization->id),
            'navItems' => $this->navigation($organization),
        ]);
    }

    public function show(Request $request, Organization $organization, int $lead): View
    {
        $membership = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot;
        $record = $this->scopedLeads($request, $organization, (int) $membership->clinic_id)->whereKey($lead)->with(['clinic', 'assignee', 'selectedClinic'])->firstOrFail();
        $canManageLeads = $request->user()->hasPermissionInOrganization('leads.manage', $organization->id);
        $request->user()->unreadNotifications()->get()->filter(fn ($notification) => in_array(($notification->data['type'] ?? null), ['website_lead_received', 'lead_assigned'], true) && (int) ($notification->data['organization_id'] ?? 0) === (int) $organization->id && (int) ($notification->data['lead_id'] ?? 0) === (int) $record->id)->each->markAsRead();

        return view('organization.leads.show', [
            'organization' => $organization,
            'lead' => $record,
            'calls' => $record->callLogs()->with(['actor', 'selectedClinic'])->latest('called_at')->get(),
            'clinics' => $organization->clinics()->where('status', 'active')->when($membership->clinic_id, fn ($query) => $query->whereKey($membership->clinic_id))->orderBy('name')->get(),
            'assignees' => $canManageLeads ? $organization->users()->join('roles', 'roles.id', '=', 'organization_user.role_id')->where('roles.key', 'lead-executive')->where('organization_user.is_active', true)->when(! $request->user()->isOrganizationSuperAdmin($organization->id), fn ($query) => $query->where('users.id', $request->user()->id))->select('users.id', 'users.name')->orderBy('users.name')->get() : collect(),
            'canManageLeads' => $canManageLeads,
            'isSuperAdmin' => $request->user()->isOrganizationSuperAdmin($organization->id),
            'navItems' => $this->navigation($organization),
        ]);
    }

    public function assign(Request $request, Organization $organization, int $lead): RedirectResponse
    {
        $membership = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot;
        $record = $this->scopedLeads($request, $organization, (int) $membership->clinic_id)->whereKey($lead)->firstOrFail();
        $data = $request->validate(['assigned_to' => ['required', 'integer']]);
        if (! $request->user()->isOrganizationSuperAdmin($organization->id)) abort_unless((int) $data['assigned_to'] === (int) $request->user()->id, 403);
        $assignee = $organization->users()->whereKey($data['assigned_to'])->wherePivot('is_active', true)->firstOrFail();
        abort_unless(Role::whereKey($assignee->pivot->role_id)->where('organization_id', $organization->id)->where('key', 'lead-executive')->exists(), 422, 'Choose an active Lead Executive in this organization.');
        abort_unless(! $assignee->pivot->clinic_id || (int) $assignee->pivot->clinic_id === (int) $record->clinic_id, 422, 'Choose a caller assigned to this clinic.');

        DB::transaction(function () use ($request, $organization, $record, $assignee): void {
            $locked = Lead::whereKey($record->id)->where('organization_id', $organization->id)->lockForUpdate()->firstOrFail();
            $locked->update(['assigned_to' => $assignee->id, 'status' => in_array($locked->status, ['new', 'assigned'], true) ? 'assigned' : $locked->status]);
            $this->audit($request, $organization, $locked, 'lead.assigned', ['assigned_to' => $assignee->id]);
            DB::afterCommit(fn () => User::find($assignee->id)?->notify(new LeadAssigned($locked->fresh(['organization']))));
        });

        return back()->with('status', 'Lead assigned to '.$assignee->name.'.');
    }

    public function logCall(Request $request, Organization $organization, int $lead): RedirectResponse
    {
        $membership = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot;
        $record = $this->scopedLeads($request, $organization, (int) $membership->clinic_id)->whereKey($lead)->firstOrFail();
        abort_unless($record->assigned_to === $request->user()->id || $request->user()->isOrganizationSuperAdmin($organization->id), 403, 'Assign this lead to yourself before logging a call.');
        $data = $request->validate([
            'outcome' => ['required', 'in:answered,no_answer,callback_requested,appointment_booked,not_interested,wrong_number'],
            'selected_clinic_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        if (! empty($data['selected_clinic_id'])) $organization->clinics()->whereKey($data['selected_clinic_id'])->where('status', 'active')->firstOrFail();

        DB::transaction(function () use ($request, $organization, $record, $data): void {
            $locked = Lead::whereKey($record->id)->where('organization_id', $organization->id)->lockForUpdate()->firstOrFail();
            $calledAt = now();
            LeadCallLog::create([
                'organization_id' => $organization->id,
                'lead_id' => $locked->id,
                'actor_user_id' => $request->user()->id,
                'selected_clinic_id' => $data['selected_clinic_id'] ?? null,
                'outcome' => $data['outcome'],
                'notes' => isset($data['notes']) ? trim($data['notes']) : null,
                'called_at' => $calledAt,
            ]);
            $status = match ($data['outcome']) {
                'appointment_booked' => 'converted',
                'not_interested', 'wrong_number' => 'closed',
                default => 'contacted',
            };
            $locked->update([
                'status' => $status,
                'selected_clinic_id' => $data['selected_clinic_id'] ?? $locked->selected_clinic_id,
                'last_contacted_at' => $calledAt,
            ]);
            $this->audit($request, $organization, $locked, 'lead.call_logged', ['outcome' => $data['outcome'], 'selected_clinic_id' => $data['selected_clinic_id'] ?? null]);
        });

        return back()->with('status', 'Call outcome recorded.');
    }

    private function scopedLeads(Request $request, Organization $organization, int $clinicId)
    {
        return Lead::query()->where('organization_id', $organization->id)
            ->when($clinicId, fn ($query) => $query->where('clinic_id', $clinicId))
            ->when(! $request->user()->isOrganizationSuperAdmin($organization->id), fn ($query) => $query->where(fn ($scope) => $scope->whereNull('assigned_to')->orWhere('assigned_to', $request->user()->id)));
    }

    private function audit(Request $request, Organization $organization, Lead $lead, string $action, array $metadata): void
    {
        SecurityAuditLog::create([
            'organization_id' => $organization->id,
            'actor_user_id' => $request->user()->id,
            'action' => $action,
            'subject_type' => 'Lead',
            'subject_id' => (string) $lead->id,
            'metadata' => $metadata + ['reference' => $lead->reference],
            'ip_address' => $request->ip(),
        ]);
    }

    private function navigation(Organization $organization): array
    {
        return [
            ['label' => 'Overview', 'url' => route('organization.dashboard', $organization->slug)],
            ['label' => 'Leads', 'url' => route('organization.leads.index', $organization->slug), 'active' => request()->routeIs('organization.leads.*')],
            ['label' => 'Public website', 'url' => route('home')],
        ];
    }
}
