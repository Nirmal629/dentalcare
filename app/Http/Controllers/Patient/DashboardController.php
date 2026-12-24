<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $organization = auth()->user()->activeOrganizations()->firstOrFail();
        return view('patient.dashboard', [
            'organization' => $organization,
            'clinics' => Clinic::where('organization_id', $organization->id)->where('status', 'active')->orderBy('name')->get(),
            'navItems' => [['label' => 'Overview', 'url' => route('patient.dashboard'), 'active' => true], ['label' => 'Public website', 'url' => route('home')]],
        ]);
    }
}
