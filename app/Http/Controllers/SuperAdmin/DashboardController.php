<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private function report(Organization $tenant): array
    {
        $timezone = $tenant->settings['analytics_timezone'] ?? config('app.timezone');
        $threshold = (int) ($tenant->settings['drop_threshold'] ?? 20);
        $today = now($timezone)->toImmutable();
        $start = $today->startOfMonth()->toDateString();
        $cutoff = $today->subMonthNoOverflow()->toDateString();
        $events = \Illuminate\Support\Facades\DB::table('website_events')->where('organization_id', $tenant->id)
            ->whereBetween('day', [$today->startOfMonth()->subMonth()->toDateString(), $today->toDateString()]);
        $daily = (clone $events)->where('kind', 'click')->selectRaw('day, count(*) as total')->groupBy('day')->orderByDesc('day')->pluck('total', 'day');
        $current = $daily->filter(fn ($n, $day) => $day >= $start)->sum();
        $prior = $daily->sum() - $current;
        $matched = $daily->filter(fn ($n, $day) => $day <= $cutoff)->sum();
        $change = $matched ? 100 * ($current - $matched) / $matched : null;
        $pages = $events->where('day', '>=', $start)->groupBy('page')
            ->selectRaw("page, count(distinct visitor) as reach, sum(case when kind = 'click' then 1 else 0 end) as clicks")
            ->orderByDesc('clicks')->limit(10)->get();

        return compact('today', 'timezone', 'threshold', 'daily', 'current', 'prior', 'matched', 'change', 'pages');
    }

    public function __invoke(): View
    {
        $organization = auth()->user()->activeOrganizations()->firstOrFail();
        $canViewLeads = auth()->user()->hasPermissionInOrganization('leads.view', $organization->id);
        $organizationLeadIds = $canViewLeads ? \App\Models\Lead::where('organization_id', $organization->id)->pluck('id')->flip() : collect();
        $navItems = [
                ['label' => 'Overview', 'url' => route('superadmin.dashboard'), 'active' => true],
                ['label' => 'Clinics', 'url' => route('organization.clinics.index', $organization->slug)],
                ['label' => 'Users & roles', 'url' => route('organization.access.index', $organization->slug)],
                ['label' => 'Appointment requests', 'url' => route('organization.appointments.index', $organization->slug)],
            ];
        if ($canViewLeads) $navItems[] = ['label' => 'Lead queue', 'url' => route('organization.leads.index', $organization->slug)];
        $navItems[] = ['label' => 'Security activity', 'url' => route('organization.access.audit', $organization->slug)];
        $navItems[] = ['label' => 'Public website', 'url' => route('home')];

        return view('superadmin.dashboard', [
            'organization' => $organization,
            'analytics' => $organization->pivot->clinic_id ? null : $this->report($organization),
            'clinicCount' => $organization->clinics()->count(),
            'userCount' => $organization->users()->count(),
            'requestCount' => \App\Models\AppointmentRequest::where('organization_id', $organization->id)->where('status', 'pending')->count(),
            'leadCount' => $canViewLeads ? \App\Models\Lead::where('organization_id', $organization->id)->whereIn('status', ['new', 'assigned', 'contacted'])->count() : null,
            'leadAlerts' => $canViewLeads ? auth()->user()->unreadNotifications()->get()->filter(fn ($notification) => in_array(($notification->data['type'] ?? null), ['website_lead_received', 'lead_assigned'], true) && (int) ($notification->data['organization_id'] ?? 0) === (int) $organization->id && $organizationLeadIds->has((int) ($notification->data['lead_id'] ?? 0)))->take(5) : collect(),
            'recentRequests' => \App\Models\AppointmentRequest::where('organization_id', $organization->id)->with('clinic')->latest()->limit(5)->get(),
            'navItems' => $navItems,
        ]);
    }
}
