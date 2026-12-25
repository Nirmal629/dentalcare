<?php

namespace App\Http\Controllers\CharteredAccountant;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $organization = auth()->user()->activeOrganizations()->firstOrFail();
        return view('chartered-accountant.dashboard', [
            'organization' => $organization,
            'clinicCount' => $organization->clinics()->count(),
            'clinics' => $organization->clinics()->orderBy('name')->get(),
            'navItems' => [['label' => 'Overview', 'url' => route('accountant.home'), 'active' => request()->routeIs('accountant.dashboard', 'accountant.home')], ['label' => 'Payments', 'url' => route('payments.index', $organization->slug), 'active' => request()->routeIs('payments.*')], ['label' => 'Public website', 'url' => route('home')]],
        ]);
    }
}
