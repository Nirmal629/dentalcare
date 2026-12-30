<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\SecurityAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoyaltyController extends Controller
{
    public function index(Request $request, Organization $organization)
    {
        $clinic = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot->clinic_id;
        $accounts = DB::table('loyalty_accounts')->join('patients', 'patients.id', '=', 'loyalty_accounts.patient_id')->where('loyalty_accounts.organization_id', $organization->id)->when($clinic, fn ($q) => $q->where('patients.clinic_id', $clinic))->select('loyalty_accounts.*', 'patients.full_name', 'patients.patient_number')->orderByDesc('points')->paginate(25);
        $settings = $organization->settings ?? [];

        return view('organization.loyalty', compact('organization', 'accounts', 'settings'));
    }

    public function update(Request $request, Organization $organization)
    {
        abort_if($request->user()->activeOrganizations()->whereKey($organization->id)->firstOrFail()->pivot->clinic_id, 403);
        $data = $request->validate(['points_per_100_paise' => 'required|integer|between:0,100', 'redemption_paise_per_point' => 'required|integer|between:1,10000', 'starts' => 'nullable|date_format:Y-m-d', 'ends' => 'nullable|date_format:Y-m-d', 'cap_bps' => 'required|integer|between:0,10000', 'product' => 'sometimes|boolean', 'treatment' => 'sometimes|boolean']);
        abort_if(! empty($data['starts']) && ! empty($data['ends']) && $data['ends'] < $data['starts'], 422);
        DB::transaction(function () use ($organization, $request, $data) {
            $org = Organization::lockForUpdate()->findOrFail($organization->id);
            $settings = $org->settings ?? [];
            $settings['loyalty'] = $data;
            $org->update(['settings' => $settings]);
            SecurityAuditLog::create(['organization_id' => $org->id, 'actor_user_id' => $request->user()->id, 'action' => 'loyalty.settings_updated', 'subject_type' => 'Organization', 'subject_id' => (string) $org->id, 'metadata' => $data]);
        });

        return back()->with('status', 'Loyalty settings saved.');
    }

    public function redeem()
    {
        return back()->withErrors(['points' => 'Apply points when recording the visit or product payment.']);
    }
}
