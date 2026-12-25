<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\AppointmentRequest;
use Illuminate\View\View;

class OrganizationDashboardController extends Controller
{
    public function __invoke(Organization $organization): View
    {
        $membership = auth()->user()->organizations()->whereKey($organization->id)->firstOrFail()->pivot;
        $canViewRequests = auth()->user()->hasPermissionInOrganization('appointments.view', $organization->id);
        $requests = AppointmentRequest::where('organization_id', $organization->id);
        if ($membership->clinic_id) $requests->where('clinic_id', $membership->clinic_id);
        return view('organization.dashboard', [
            'organization' => $organization,
            'membership' => $membership,
            'clinicCount' => $organization->clinics()->count(),
            'userCount' => $organization->users()->wherePivot('is_active', true)->count(),
            'canViewRequests' => $canViewRequests,
            'requestCount' => $canViewRequests ? (clone $requests)->where('status', 'pending')->count() : null,
            'recentRequests' => $canViewRequests ? $requests->with('clinic')->latest()->limit(6)->get() : collect(),
        ]);
    }
}
