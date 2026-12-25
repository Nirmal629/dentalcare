<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $organization = auth()->user()->activeOrganizations()->firstOrFail();
        $billing = \App\Models\AppointmentRequest::where('organization_id', $organization->id)
            ->where('status', 'completed')
            ->when($organization->pivot->clinic_id, fn ($q) => $q->where('clinic_id', $organization->pivot->clinic_id))
            ->whereHas('patient', fn ($q) => $q->where('portal_user_id', auth()->id())->where('status', 'active')
                ->where('organization_id', $organization->id)->whereColumn('patients.clinic_id','appointment_requests.clinic_id'))
            ->whereHas('clinic', fn ($q) => $q->where('status','active'))
            ->where(fn ($q) => $q->whereNotNull('charge_paise')->orWhereHas('payment'))
            ->with(['clinic','payment'])->latest('id')->paginate(10);

        return response()->view('patient.dashboard', [
            'billing' => $billing,
            'organization' => $organization,
            'clinics' => Clinic::where('organization_id', $organization->id)->where('status', 'active')->orderBy('name')->get(),
            'navItems' => [['label' => 'Overview', 'url' => route('patient.home'), 'active' => request()->routeIs('patient.dashboard', 'patient.home')], ['label' => 'Public website', 'url' => route('home')]],
        ])->header('Cache-Control', 'private, no-store');
    }
}
