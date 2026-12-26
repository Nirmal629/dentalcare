<?php

namespace App\Http\Controllers;

use App\Models\AppointmentRequest;
use App\Models\Organization;
use App\Models\SecurityAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GatewayController extends Controller
{
    public function reconcile(Request $request, Organization $organization, int $visit)
    {
        $membership = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot;
        $record = AppointmentRequest::where('organization_id', $organization->id)->whereKey($visit)
            ->when($membership->clinic_id, fn ($query) => $query->where('clinic_id', $membership->clinic_id))
            ->firstOrFail();
        $link = DB::table('gateway_links')->where('organization_id', $organization->id)
            ->where('appointment_request_id', $record->id)->where('status', 'open')->latest('id')->first();
        abort_unless($link, 404);
        $keys = $this->credentials($record->clinic_id);
        abort_unless($link->account === $keys['account'], 409);
        try {
            $response = Http::withBasicAuth($keys['key'], $keys['secret'])->withoutRedirecting()->timeout(8)
                ->get('https://api.razorpay.com/v1/payment_links/'.rawurlencode($link->link_id));
        } catch (\Illuminate\Http\Client\ConnectionException) {
            abort(503, 'Gateway status is temporarily unavailable.');
        }
        abort_unless($response->successful() && $response->json('id') === $link->link_id
            && $response->json('reference_id') === $link->reference
            && $response->json('amount') === (int) $link->amount_paise
            && $response->json('currency') === 'INR', 502);
        $status = $response->json('status');
        abort_unless(in_array($status, ['created', 'partially_paid', 'paid', 'expired', 'cancelled'], true), 502);
        if (in_array($status, ['created', 'partially_paid'], true)) {
            return back()->with('status', 'Gateway checkout remains open. Cash collection is blocked.');
        }
        if ($status === 'paid') {
            return back()->with('status', 'Gateway reports this link paid. Cash collection remains blocked pending payment reconciliation.');
        }
        abort_unless($response->json('amount_paid') === 0, 409);
        DB::transaction(function () use ($link, $organization, $request, $status): void {
            $current = DB::table('gateway_links')->where('id', $link->id)->lockForUpdate()->first();
            abort_unless($current && in_array($current->status, ['open', $status], true), 409);
            if ($current->status === $status) return;
            DB::table('gateway_links')->where('id', $link->id)->update(['status' => $status, 'updated_at' => now()]);
            SecurityAuditLog::create([
                'organization_id' => $organization->id, 'actor_user_id' => $request->user()->id,
                'action' => 'gateway.reconciled_'.$status, 'subject_type' => 'GatewayLink',
                'subject_id' => (string) $link->id,
                'metadata' => ['reference' => $link->reference], 'ip_address' => $request->ip(),
            ]);
        }, 3);

        return back()->with('status', 'Gateway confirmed this checkout ended without payment. Cash collection can resume.');
    }

    private function credentials(int $clinic): array
    {
        $keys = config("razorpay.clinics.$clinic", []);
        abort_unless(! app()->isProduction() && str_starts_with($keys['key'] ?? '', 'rzp_test_')
            && filled($keys['secret'] ?? null) && filled($keys['webhook'] ?? null) && filled($keys['account'] ?? null), 503);
        return $keys;
    }

    public function checkout(Request $request, int $visit)
    {
        $org = app('currentOrganization');
        $url = DB::transaction(function () use ($org, $visit, $request) {
            $record = AppointmentRequest::where('organization_id', $org->id)->whereKey($visit)
                ->when($org->pivot->clinic_id, fn ($q) => $q->where('clinic_id', $org->pivot->clinic_id))
                ->where('status', 'completed')->where('charge_paise','>',0)
                ->whereHas('clinic', fn ($q) => $q->where('status','active'))
                ->lockForUpdate()->firstOrFail();
            $record->patient()->where('portal_user_id', $request->user()->id)->where('status','active')
                ->where('organization_id', $org->id)->where('clinic_id', $record->clinic_id)->lockForUpdate()->firstOrFail();
            abort_if($record->payment()->exists(), 409);
            $keys = $this->credentials($record->clinic_id);
            $active = DB::table('gateway_links')->where('appointment_request_id', $visit)->where('status','open')->first();
            if ($active) {
                abort_unless($active->account === $keys['account'] && $active->initiator_id === $request->user()->id, 409);
                return decrypt($active->url);
            }
            $reference = (string) Str::uuid();
            try {
                $response = Http::withBasicAuth($keys['key'], $keys['secret'])->withoutRedirecting()->timeout(8)
                    ->post('https://api.razorpay.com/v1/payment_links', [
                        'amount' => (int) $record->charge_paise, 'currency' => 'INR', 'accept_partial' => false,
                        'reference_id' => $reference, 'description' => 'Clinic visit',
                        'expire_by' => now()->addHour()->timestamp,
                        'notify' => ['sms' => false, 'email' => false],
                    ]);
            } catch (\Illuminate\Http\Client\ConnectionException) {
                abort(503, 'Checkout temporarily unavailable.');
            }
            $url = $response->json('short_url');
            abort_unless($response->successful() && $response->json('reference_id') === $reference
                && $response->json('amount') === (int) $record->charge_paise && $response->json('currency') === 'INR'
                && $response->json('status') === 'created' && filled($response->json('id'))
                && is_string($url) && preg_match('~^https://(?:rzp\.io|rzp\.co|razorpay\.com)/[a-zA-Z0-9/_-]+$~D', $url), 502);
            DB::table('gateway_links')->insert([
                'organization_id' => $org->id, 'clinic_id' => $record->clinic_id, 'patient_id' => $record->patient_id,
                'appointment_request_id' => $visit, 'initiator_id' => $request->user()->id,
                'amount_paise' => $record->charge_paise, 'account' => $keys['account'], 'reference' => $reference,
                'link_id' => $response->json('id'), 'url' => encrypt($url), 'status' => 'open',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            return $url;
        });

        return redirect()->away($url, 303)->header('Referrer-Policy', 'no-referrer');
    }

    public function webhook(Request $request, int $clinic)
    {
        $keys = $this->credentials($clinic);
        abort_unless(hash_equals(hash_hmac('sha256', $request->getContent(), $keys['webhook']),
            (string) $request->header('X-Razorpay-Signature')), 403);
        $body = json_decode($request->getContent(), true);
        abort_unless(($body['account_id'] ?? null) === $keys['account'], 403);
        $event = $body['event'] ?? '';
        if (! in_array($event, ['payment_link.paid','payment_link.expired','payment_link.cancelled'], true)) return response()->noContent();
        $entity = data_get($body, 'payload.payment_link.entity');
        $link = DB::table('gateway_links')->where('clinic_id', $clinic)->where('account', $keys['account'])
            ->where('link_id', $entity['id'] ?? null)->where('reference', $entity['reference_id'] ?? null)->first();
        abort_unless($link, 404);
        DB::transaction(function () use ($link, $event, $body, $entity) {
            $visit = AppointmentRequest::lockForUpdate()->findOrFail($link->appointment_request_id);
            $row = DB::table('gateway_links')->where('id', $link->id);
            $current = $row->lockForUpdate()->first();
            $status = substr($event, strlen('payment_link.'));
            abort_unless(($entity['status'] ?? '') === $status && ($entity['currency'] ?? '') === 'INR'
                && ($entity['amount'] ?? null) === (int) $link->amount_paise, 422);
            $payment = data_get($body, 'payload.payment.entity');
            if ($current->status !== 'open') {
                abort_unless($current->status === $status && ($status !== 'paid' || $current->payment_id === ($payment['id'] ?? null)), 409);
                return;
            }
            $changes = ['status' => $status, 'updated_at' => now()];
            if ($status === 'paid') {
                abort_unless(($payment['status'] ?? '') === 'captured' && ($payment['currency'] ?? '') === 'INR'
                    && ($payment['amount'] ?? null) === (int) $link->amount_paise && filled($payment['id'] ?? null)
                    && (int) $visit->charge_paise === (int) $link->amount_paise && ! $visit->payment()->exists(), 409);
                $changes['payment_id'] = $payment['id'];
                DB::table('visit_payments')->insertOrIgnore([
                    ...\App\Services\VisitRevenueSplit::snapshot($visit, (int) $link->amount_paise),
                    'organization_id'=>$link->organization_id,'clinic_id'=>$link->clinic_id,'patient_id'=>$link->patient_id,'appointment_request_id'=>$visit->id,'recorded_by'=>$link->initiator_id,
                    'receipt'=>(string) Str::uuid(),'patient_name'=>$visit->patient_name,'clinic_name'=>$visit->clinic->name,'slot'=>$visit->preferred_date->toDateString().' '.$visit->preferred_time,'channel'=>'razorpay','account'=>$link->account,'amount_paise'=>$link->amount_paise,'paid_at'=>now('UTC'),
                ]);
            } else {
                abort_unless(($entity['amount_paid'] ?? null) === 0, 409);
            }
            $row->update($changes);
            SecurityAuditLog::create([
                'organization_id' => $link->organization_id, 'action' => 'gateway.'.$status,
                'subject_type' => 'GatewayLink', 'subject_id' => (string) $link->id,
                'metadata' => ['reference' => $link->reference],
            ]);
        }, 3);

        return response()->noContent();
    }
}
