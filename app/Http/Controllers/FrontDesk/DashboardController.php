<?php

namespace App\Http\Controllers\FrontDesk;

use App\Http\Controllers\Controller;
use App\Models\AppointmentRequest;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $organization = auth()->user()->activeOrganizations()->firstOrFail();
        $clinicId = $organization->users()->whereKey(auth()->id())->firstOrFail()->pivot->clinic_id;
        $requests = AppointmentRequest::where('organization_id', $organization->id);
        if ($clinicId) $requests->where('clinic_id', $clinicId);
        $pending = (clone $requests)->where('status', 'pending');
        $recentFollowUps = (clone $requests)->where('request_type', 'follow_up')->whereIn('status', ['pending', 'confirmed'])->with(['clinic', 'doctor'])->latest()->limit(5)->get();
        return view('frontdesk.dashboard', [
            'organization' => $organization,
            'requestCount' => (clone $pending)->count(),
            'confirmedToday' => (clone $requests)->where('status', 'confirmed')->whereDate('preferred_date', today())->count(),
            'checkedInCount' => (clone $requests)->where('status', 'present')->count(),
            'followUpCount' => (clone $requests)->where('request_type', 'follow_up')->where('status', 'pending')->count(),
            'recentRequests' => $pending->with('clinic')->latest()->limit(5)->get(),
            'recentFollowUps' => $recentFollowUps,
            'navItems' => array_values(array_filter([
                ['label' => 'Overview', 'url' => route('frontdesk.home'), 'active' => request()->routeIs('frontdesk.dashboard', 'frontdesk.home')],
                ['label' => 'Appointment requests', 'url' => route('organization.appointments.index', $organization->slug)],
                auth()->user()->hasPermissionInOrganization('patients.view', $organization->id) ? ['label' => 'Patients', 'url' => route('organization.patients.index', $organization->slug)] : null,
                ['label' => 'Public website', 'url' => route('home')],
            ])),
        ]);
    }
}
