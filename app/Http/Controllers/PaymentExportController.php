<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\SecurityAuditLog;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentExportController extends Controller
{
    public function __invoke(Request $request, Organization $organization)
    {
        $data = $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $timezone = $organization->settings['billing_timezone'] ?? 'Asia/Kolkata';
        $start = CarbonImmutable::parse($data['from'], $timezone)->startOfDay();
        $end = CarbonImmutable::parse($data['to'], $timezone)->addDay()->startOfDay();
        abort_if($start->diffInDays($end) > 367, 422, 'Select at most one year.');
        $membership = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot;
        $visitCash = DB::table('visit_payments')->where('organization_id', $organization->id)
            ->when($membership->clinic_id, fn ($q) => $q->where('clinic_id', $membership->clinic_id))
            ->where('paid_at', '>=', $start->utc())->where('paid_at', '<', $end->utc())
            ->where('channel', 'cash')
            ->selectRaw("receipt as reference, paid_at, clinic_name, patient_name, slot, channel, account, amount_paise, 'visit' as receipt_type");
        $productCash = DB::table('product_invoices as invoices')
            ->join('appointment_requests as visits', 'visits.id', '=', 'invoices.appointment_request_id')
            ->join('clinics', 'clinics.id', '=', 'invoices.clinic_id')
            ->where('invoices.organization_id', $organization->id)
            ->when($membership->clinic_id, fn ($q) => $q->where('invoices.clinic_id', $membership->clinic_id))
            ->where('invoices.channel', 'cash')
            ;
        $credits = (clone $productCash)->where('invoices.status', 'refunded')
            ->where('invoices.refunded_at', '>=', $start->utc())->where('invoices.refunded_at', '<', $end->utc())
            ->selectRaw("invoices.reference, invoices.refunded_at as paid_at, clinics.name as clinic_name, visits.patient_name, visits.reference as slot, invoices.channel, invoices.account, -CAST(invoices.total_paise AS SIGNED) as amount_paise, 'credit' as receipt_type");
        $productCash->where('invoices.paid_at', '>=', $start->utc())->where('invoices.paid_at', '<', $end->utc())
            ->selectRaw("invoices.reference, invoices.paid_at, clinics.name as clinic_name, visits.patient_name, visits.reference as slot, invoices.channel, invoices.account, invoices.total_paise as amount_paise, 'product' as receipt_type");
        $query = DB::query()->fromSub($visitCash->unionAll($productCash)->unionAll($credits), 'cash_receipts');
        $count = (clone $query)->count();
        $total = (int) (clone $query)->sum('amount_paise');
        SecurityAuditLog::create([
            'organization_id' => $organization->id, 'actor_user_id' => $request->user()->id,
            'action' => 'payment.exported', 'subject_type' => 'Organization',
            'subject_id' => (string) $organization->id,
            'metadata' => ['from' => $data['from'], 'to' => $data['to'], 'count' => $count, 'total_paise' => $total],
            'ip_address' => $request->ip(),
        ]);
        $safe = static function (string $value): string {
            if (preg_match('/^[\s\x00-\x1f]*[=+\-@]/u', $value)) $value = "'".$value;
            return $value;
        };

        return response()->streamDownload(function () use ($query, $timezone, $count, $total, $safe): void {
            $out = fopen('php://output', 'wb');
            fputcsv($out, ['Type', 'Receipt', 'Paid at ('.$timezone.')', 'Clinic', 'Patient', 'Visit', 'Channel', 'Account', 'Amount (INR)']);
            foreach ($query->orderBy('paid_at')->orderBy('reference')->cursor() as $payment) {
                fputcsv($out, [
                    $payment->receipt_type, $payment->reference,
                    CarbonImmutable::parse($payment->paid_at, 'UTC')->setTimezone($timezone)->format('Y-m-d H:i:s'),
                    $safe($payment->clinic_name), $safe($payment->patient_name), $safe($payment->slot),
                    $payment->channel, $safe($payment->account),
                    sprintf('%s%d.%02d', $payment->amount_paise < 0 ? '-' : '', intdiv(abs($payment->amount_paise), 100), abs($payment->amount_paise) % 100),
                ]);
            }
            fputcsv($out, ['TOTAL', '', '', '', '', '', '', (string) $count.' receipts',
                sprintf('%s%d.%02d', $total < 0 ? '-' : '', intdiv(abs($total), 100), abs($total) % 100)]);
            fclose($out);
        }, 'cash-receipts-'.$data['from'].'-to-'.$data['to'].'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store',
        ]);
    }
}
