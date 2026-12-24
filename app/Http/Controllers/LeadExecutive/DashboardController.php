<?php

namespace App\Http\Controllers\LeadExecutive;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View { $organization = auth()->user()->activeOrganizations()->firstOrFail(); return view('lead-executive.dashboard', ['organization' => $organization, 'navItems' => [['label' => 'Overview', 'url' => route('lead.dashboard'), 'active' => true], ['label' => 'Public website', 'url' => route('home')]]]); }
}
