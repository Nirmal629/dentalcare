<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\SecurityAuditLog;
use Illuminate\View\View;

class OrganizationAuditController extends Controller
{
    public function __invoke(Organization $organization): View
    {
        return view('organization.audit', [
            'organization' => $organization,
            'logs' => SecurityAuditLog::where('organization_id', $organization->id)->with('actor')->latest()->paginate(50),
        ]);
    }
}
