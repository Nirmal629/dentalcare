<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use Illuminate\View\View;
use App\Models\AppointmentRequest;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $organization = auth()->user()->activeOrganizations()->firstOrFail();
        $waiting = AppointmentRequest::where('organization_id', $organization->id)->where('doctor_user_id', auth()->id())->where('status', 'present')->with('clinic')->orderBy('checked_in_at')->get();
        $followUps = AppointmentRequest::where('organization_id', $organization->id)->where('doctor_user_id', auth()->id())->where('request_type', 'follow_up')->whereIn('status', ['pending', 'confirmed'])->with('clinic')->orderBy('preferred_date')->limit(12)->get();
        $followUpQuery = AppointmentRequest::where('organization_id', $organization->id)->where('doctor_user_id', auth()->id())->where('request_type', 'follow_up');
        return view('doctor.dashboard', [
            'organization' => $organization,
            'waiting' => $waiting,
            'followUps' => $followUps,
            'pendingFollowUps' => (clone $followUpQuery)->where('status', 'pending')->count(),
            'confirmedFollowUps' => (clone $followUpQuery)->where('status', 'confirmed')->whereDate('preferred_date', '>=', today())->count(),
            'navItems' => [['label' => 'Overview', 'url' => route('doctor.home'), 'active' => request()->routeIs('doctor.dashboard', 'doctor.home')], ['label' => 'Waiting patients', 'url' => route('doctor.waiting'), 'active' => request()->routeIs('doctor.waiting')], ['label' => 'Public website', 'url' => route('home')]],
        ]);
    }

    public function waiting(): View
    {
        return $this();
    }
}
