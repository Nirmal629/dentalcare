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
        $filters = $request->validate(['tab' => ['nullable', 'in:balances,activity,redemptions'], 'search' => ['nullable', 'string', 'max:100']]);
        $clinic = $request->user()->activeOrganizations()->whereKey($organization->id)->firstOrFail()->pivot->clinic_id;
        $tab = $filters['tab'] ?? 'balances';
        $search = trim($filters['search'] ?? '');
        $patients = fn ($query) => $query->join('patients', function ($join) use ($organization, $query) {
            $join->on('patients.id', '=', $query->from.'.patient_id')
                ->where('patients.organization_id', '=', $organization->id);
        })->where($query->from.'.organization_id', $organization->id)
            ->when($clinic, fn ($q) => $q->where('patients.clinic_id', $clinic));
        $accountsQuery = $patients(DB::table('loyalty_accounts'));
        $summary = (clone $accountsQuery)->selectRaw('COUNT(*) as patient_count, COALESCE(SUM(loyalty_accounts.points), 0) as total_points')->first();
        $filterSearch = fn ($query) => $query->when($search !== '', fn ($q) => $q->where(function ($q) use ($search) {
            $q->where('patients.full_name', 'like', '%'.$search.'%')->orWhere('patients.patient_number', 'like', '%'.$search.'%');
        }));
        $accounts = $tab === 'balances' ? $filterSearch(clone $accountsQuery)
            ->select('loyalty_accounts.*', 'patients.full_name', 'patients.patient_number')
            ->orderByDesc('loyalty_accounts.points')->orderBy('patients.full_name')->paginate(20)->withQueryString() : null;
        $activity = $tab === 'activity' ? $filterSearch($patients(DB::table('loyalty_transactions')))
            ->select('loyalty_transactions.*', 'patients.full_name', 'patients.patient_number')
            ->orderByDesc('loyalty_transactions.created_at')->orderByDesc('loyalty_transactions.id')->paginate(20)->withQueryString() : null;
        $redemptions = $tab === 'redemptions' ? $filterSearch($patients(DB::table('loyalty_redemptions')))
            ->leftJoin('users', 'users.id', '=', 'loyalty_redemptions.redeemed_by')
            ->select('loyalty_redemptions.*', 'patients.full_name', 'patients.patient_number', 'users.name as redeemed_by_name')
            ->orderByDesc('loyalty_redemptions.created_at')->orderByDesc('loyalty_redemptions.id')->paginate(20)->withQueryString() : null;
        $settings = $organization->settings ?? [];

        return view('organization.loyalty', compact('organization', 'accounts', 'activity', 'redemptions', 'settings', 'clinic', 'summary', 'tab', 'search'));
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
