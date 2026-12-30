<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\Role;
use App\Models\SecurityAuditLog;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinanceSummaryController extends Controller
{
    public function index(Request $request, Organization $organization)
    {
        $request->validate(['date' => 'nullable|date_format:Y-m-d']);
        $zone = data_get($organization->settings, 'billing_timezone', 'Asia/Kolkata');
        $day = CarbonImmutable::parse($request->input('date') ?: 'today', $zone)->startOfDay();
        $clinic = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot->clinic_id;
        $scope = fn ($table) => DB::table($table)->where('organization_id', $organization->id)
            ->when($clinic, fn ($q) => $q->where('clinic_id', $clinic));
        $period = fn ($query, $field) => $query->where($field, '>=', $day->utc())->where($field, '<', $day->addDay()->utc());
        $visits = $period($scope('visit_payments'), 'paid_at');
        $sales = $period($scope('product_invoices'), 'paid_at');
        $credits = $period($scope('product_invoices'), 'refunded_at');
        $tax = $sales->sum('tax_paise') - $credits->sum('tax_paise');
        $visitTotal = $visits->sum('amount_paise');
        $saleTotal = $sales->sum('total_paise');
        $creditTotal = $credits->sum('total_paise');
        $net = $visitTotal + $saleTotal - $creditTotal;
        $discounts = $visits->sum('discount_paise') + $sales->sum('discount_paise') - $credits->sum('discount_paise');
        $closed = $scope('payment_day_closings')->where('closing_date', $day->toDateString())->get();
        $shares = $visits->whereNotNull('provider_share_paise')->groupBy('provider_user_id')
            ->selectRaw('provider_user_id, SUM(amount_paise) gross, SUM(provider_share_paise) share')->get();
        $doctors = $this->doctors($organization)->get()->keyBy('id');

        return response()->view('payments.summary', compact('visitTotal', 'saleTotal', 'creditTotal', 'discounts', 'organization', 'day', 'tax', 'net', 'closed', 'shares', 'doctors', 'clinic'))
            ->header('Cache-Control', 'private, no-store');
    }

    private function doctors(Organization $organization)
    {
        return $organization->users()->wherePivot('is_active', true)->whereIn('organization_user.role_id',
            Role::whereOrganizationId($organization->id)->where('key', 'doctor')->select('id'));
    }

    public function configure(Request $request, Organization $organization)
    {
        abort_unless($request->user()->isOrganizationSuperAdmin($organization->id)
            && ! $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot->clinic_id, 403);
        $data = $request->validate(['doctor' => 'nullable|required_with:provider_rate|integer', 'provider_rate' => 'nullable|required_with:doctor|integer|between:0,10000',
            'product_tax' => 'required|integer|between:0,2800']);
        if (! empty($data['doctor'])) {
            $this->doctors($organization)->findOrFail($data['doctor']);
        }
        DB::transaction(function () use ($organization, $data, $request) {
            $org = Organization::lockForUpdate()->findOrFail($organization->id);
            $settings = $org->settings ?? [];
            if (! empty($data['doctor'])) {
                data_set($settings, 'billing.provider_rates.'.$data['doctor'], (int) $data['provider_rate']);
            }
            data_set($settings, 'billing.product_tax_rate_bps', (int) $data['product_tax']);
            $org->update(['settings' => $settings]);
            SecurityAuditLog::create(['organization_id' => $org->id, 'actor_user_id' => $request->user()->id,
                'action' => 'billing.rates_updated', 'subject_type' => 'Organization', 'subject_id' => (string) $org->id, 'metadata' => $data]);
        });

        return back()->with('status','Billing rates saved.');
    }
}
