<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $organization = auth()->user()->activeOrganizations()->firstOrFail();
        return view('superadmin.dashboard', [
            'organization' => $organization,
            'clinicCount' => $organization->clinics()->count(),
            'userCount' => $organization->users()->count(),
            'requestCount' => \App\Models\AppointmentRequest::where('organization_id', $organization->id)->where('status', 'pending')->count(),
            'recentRequests' => \App\Models\AppointmentRequest::where('organization_id', $organization->id)->with('clinic')->latest()->limit(5)->get(),
            'navItems' => [
                ['label' => 'Overview', 'url' => route('superadmin.dashboard'), 'active' => true],
                ['label' => 'Clinics', 'url' => route('organization.clinics.index', $organization->slug)],
                ['label' => 'Users & roles', 'url' => route('organization.access.index', $organization->slug)],
                ['label' => 'Appointment requests', 'url' => route('organization.appointments.index', $organization->slug)],
                ['label' => 'Security activity', 'url' => route('organization.access.audit', $organization->slug)],
                ['label' => 'Public website', 'url' => route('home')],
            ],
        ]);
    }
}
