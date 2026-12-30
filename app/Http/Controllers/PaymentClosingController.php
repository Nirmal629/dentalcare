<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\SecurityAuditLog;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentClosingController extends Controller
{
    public function close(Request $request, Organization $organization)
    {
        $data = $request->validate([
            'clinic_id' => ['required', 'integer'],
            'closing_date' => ['required', 'date_format:Y-m-d'],
        ]);
        $zone = $organization->settings['billing_timezone'] ?? 'Asia/Kolkata';
        $day = CarbonImmutable::parse($data['closing_date'], $zone)->startOfDay();
        if ($day->greaterThan(CarbonImmutable::now($zone)->startOfDay())) {
            throw ValidationException::withMessages(['closing_date' => 'The closing date cannot be in the future.']);
        }

        $result = DB::transaction(function () use ($organization, $request, $data, $day): int {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            $membership = $organization->users()->whereKey($request->user()->id)
                ->wherePivot('is_active', true)->firstOrFail()->pivot;
            abort_unless($request->user()->hasPermissionInOrganization('payments.view', $organization->id)
                && $request->user()->hasPermissionInOrganization('payments.collect', $organization->id), 403);
            abort_if($membership->clinic_id && (int) $membership->clinic_id !== (int) $data['clinic_id'], 404);
            $clinic = $organization->clinics()->lockForUpdate()->findOrFail($data['clinic_id']);
            $identity = ['clinic_id' => $clinic->id, 'closing_date' => $data['closing_date']];
            if (DB::table('payment_day_closings')->where($identity)->exists()) {
                throw ValidationException::withMessages(['closing_date' => 'This payment day is already closed.']);
            }

            $scope = ['organization_id' => $organization->id, 'clinic_id' => $clinic->id];
            $during = fn ($query, string $column) => $query
                ->where($column, '>=', $day->utc())
                ->where($column, '<', $day->addDay()->utc());
            $visits = $during(DB::table('visit_payments')->where($scope), 'paid_at');
            $cash = (int) (clone $visits)->where('channel', 'cash')->sum('amount_paise');
            $gateway = (int) $visits->where('channel', '!=', 'cash')->sum('amount_paise');
            $invoices = DB::table('product_invoices')->where($scope);
            $sales = (int) $during(clone $invoices, 'paid_at')->sum('total_paise');
            $credits = (int) $during($invoices, 'refunded_at')->sum('total_paise');
            $net = $cash + $gateway + $sales - $credits;
            $closingId = DB::table('payment_day_closings')->insertGetId($identity + [
                'organization_id' => $organization->id,
                'cash_paise' => $cash,
                'gateway_paise' => $gateway,
                'product_paise' => $sales,
                'refund_paise' => $credits,
                'combined_paise' => $net,
                'closed_by' => $request->user()->id,
                'closed_at' => now(),
            ]);
            SecurityAuditLog::create([
                'organization_id' => $organization->id,
                'actor_user_id' => $request->user()->id,
                'action' => 'payment.day_closed',
                'subject_type' => 'PaymentDayClosing',
                'subject_id' => (string) $closingId,
                'ip_address' => $request->ip(),
                'metadata' => [
                    'clinic_id' => $clinic->id,
                    'closing_date' => $data['closing_date'],
                    'combined_paise' => $net,
                ],
            ]);

            return $net;
        }, 3);

        return back()->with('status', 'Payment day closed. Total INR '.number_format($result / 100, 2));
    }
}
