<?php

namespace App\Http\Controllers\LeadExecutive;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = auth()->user();
        $organization = $user->activeOrganizations()->firstOrFail();
        abort_unless($user->hasPermissionInOrganization('leads.view', $organization->id), 403);
        $visible = Lead::where('organization_id', $organization->id)->where(fn ($query) => $query->whereNull('assigned_to')->orWhere('assigned_to', $user->id));
        $visibleLeadIds = (clone $visible)->pluck('id')->flip();

        return view('lead-executive.dashboard', [
            'organization' => $organization,
            'newCount' => (clone $visible)->where('status', 'new')->count(),
            'assignedCount' => (clone $visible)->where('assigned_to', $user->id)->whereIn('status', ['assigned', 'contacted'])->count(),
            'recentLeads' => (clone $visible)->with(['clinic', 'assignee'])->latest()->limit(6)->get(),
            'leadAlerts' => $user->unreadNotifications()->get()->filter(fn ($notification) => in_array(($notification->data['type'] ?? null), ['website_lead_received', 'lead_assigned'], true) && (int) ($notification->data['organization_id'] ?? 0) === (int) $organization->id && $visibleLeadIds->has((int) ($notification->data['lead_id'] ?? 0)))->take(8),
            'navItems' => [
                ['label' => 'Overview', 'url' => route('lead.dashboard'), 'active' => true],
                ['label' => 'Lead queue', 'url' => route('organization.leads.index', $organization->slug)],
                ['label' => 'Public website', 'url' => route('home')],
            ],
        ]);
    }
}
