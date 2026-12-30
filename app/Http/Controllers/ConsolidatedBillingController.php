<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\SecurityAuditLog;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConsolidatedBillingController
{
    public function __invoke(Request $request, Organization $organization)
    {
        $data = $request->validate(['from' => 'required|date_format:Y-m-d', 'to' => 'required|date_format:Y-m-d|after_or_equal:from']);
        $zone = $organization->settings['billing_timezone'] ?? 'Asia/Kolkata';
        $start = CarbonImmutable::parse($data['from'], $zone)->startOfDay();
        $end = CarbonImmutable::parse($data['to'], $zone)->startOfDay()->addDay();
        abort_if($end > $start->addDays(366), 422, 'Choose up to 366 days.');
        $clinic = $request->user()->activeOrganizations()->whereKey($organization->id)->firstOrFail()->pivot->clinic_id;
        $scope = fn ($table, $date) => DB::table($table)->where('organization_id', $organization->id)->when($clinic, fn ($q) => $q->where('clinic_id', $clinic))->where($date, '>=', $start->utc())->where($date, '<', $end->utc());
        $base = 'clinic_id, appointment_request_id, channel, discount_paise';
        $rows = $scope('visit_payments', 'paid_at')->selectRaw("$base, paid_at AS event_time, receipt AS ref, 'visit' AS kind, amount_paise AS net, NULL AS tax_rate_bps, 0 AS tax, provider_user_id, provider_rate_bps, provider_share_paise");
        foreach (['paid_at' => 'sale', 'refunded_at' => 'credit'] as $date => $kind) {
            $rows->unionAll($scope('product_invoices', $date)->selectRaw("$base, $date AS event_time, reference AS ref, '$kind' AS kind, total_paise AS net, tax_rate_bps, tax_paise AS tax, NULL, NULL, NULL"));
        }
        $out = fopen('php://temp', 'w+');
        $put = fn ($row) => fputcsv($out, $row, ',', '"', '');
        $put(['Organization ID', 'Clinic ID', "Date ($zone)", 'Visit ID', 'Type', 'Receipt or invoice', 'Channel', 'Tax bps', 'Provider ID', 'Share bps', 'Original INR', 'Discount INR', 'Subtotal INR', 'Tax INR', 'Net INR', 'Provider INR', 'Clinic remainder INR']);
        $money = fn ($n) => ($n < 0 ? '-' : '').intdiv(abs($n), 100).'.'.sprintf('%02d', abs($n) % 100);
        $totals = array_fill(0, 7, 0);
        foreach ($rows->orderBy('event_time')->orderBy('ref')->cursor() as $row) {
            $sign = $row->kind === 'credit' ? -1 : 1;
            $share = $row->provider_share_paise ?? 0;
            $values = [$row->net - $row->tax + $row->discount_paise, $row->discount_paise, $row->net - $row->tax, $row->tax, $row->net, $share, $row->net - $share];
            foreach ($values as $i => $value) {
                $values[$i] = $sign * $value;
                $totals[$i] += $values[$i];
            }
            $put([$organization->id, $row->clinic_id, CarbonImmutable::parse($row->event_time, 'UTC')->setTimezone($zone)->toDateTimeString(), $row->appointment_request_id, $row->kind, $row->ref, $row->channel, $row->tax_rate_bps, $row->provider_user_id, $row->provider_rate_bps, ...array_map($money, $values)]);
        }
        $put(['Total', ...array_fill(0, 9, ''), ...array_map($money, $totals)]);
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);
        SecurityAuditLog::create(['organization_id' => $organization->id, 'actor_user_id' => $request->user()->id, 'action' => 'billing.consolidated_export', 'subject_type' => 'Organization', 'subject_id' => (string) $organization->id, 'metadata' => $data + ['clinic_id' => $clinic, 'timezone' => $zone, 'net_paise' => $totals[4], 'sha256' => hash('sha256', $csv)]]);

        return response($csv, 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="billing-'.$data['from'].'-'.$data['to'].'.csv"', 'Cache-Control' => 'private, no-store']);
    }
}
