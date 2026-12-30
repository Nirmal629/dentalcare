<?php

namespace App\Http\Controllers;

use App\Models\AppointmentRequest;
use App\Models\Organization;
use App\Models\SecurityAuditLog;
use App\Services\BillDiscount;
use App\Services\IntegrationManager;
use App\Services\PaymentDayGuard;
use App\Services\VisitRevenueSplit;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VisitPaymentController extends Controller
{
    private function scoped($query, Organization $organization, Request $request)
    {
        $clinic = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot->clinic_id;

        return $query->where('organization_id', $organization->id)->when($clinic, fn ($q) => $q->where('clinic_id', $clinic));
    }

    private function visits(Organization $organization, Request $request)
    {
        return $this->scoped(AppointmentRequest::query(), $organization, $request)
            ->where('status', 'completed')->whereNotNull('patient_id')
            ->whereHas('clinic', fn ($q) => $q->where('status', 'active'));
    }

    public function index(Request $request, Organization $organization)
    {
        $request->validate(['day' => 'nullable|date_format:Y-m-d']);
        $zone = $organization->settings['billing_timezone'] ?? 'Asia/Kolkata';
        $day = CarbonImmutable::parse($request->input('day') ?: 'today', $zone)->startOfDay();
        $payments = $this->scoped(DB::table('visit_payments'), $organization, $request)
            ->where('channel', 'cash')->where('paid_at', '>=', $day->utc())->where('paid_at', '<', $day->addDay()->utc());
        $collect = $request->user()->hasPermissionInOrganization('payments.collect', $organization->id);
        $visits = $collect ? $this->visits($organization, $request)->with('clinic')
            ->whereNotIn('id', DB::table('visit_payments')->select('appointment_request_id'))
            ->latest('id')->paginate(15, ['*'], 'visits')->withQueryString() : null;
        $openLinks = $collect ? $this->scoped(DB::table('gateway_links'), $organization, $request)
            ->where('status', 'open')->where('is_simulated', false)->latest('id')->limit(20)->get() : collect();
        $simulations = $this->scoped(DB::table('simulated_payment_transactions'), $organization, $request)
            ->where('updated_at', '>=', $day->utc())->where('updated_at', '<', $day->addDay()->utc())
            ->latest('updated_at')->limit(20)->get();
        $total = (int) (clone $payments)->sum('amount_paise');
        $productPayments = $this->scoped(DB::table('product_invoices'), $organization, $request)
            ->where('channel', 'cash')->where('paid_at', '>=', $day->utc())->where('paid_at', '<', $day->addDay()->utc());
        $productTotal = (int) (clone $productPayments)->sum('total_paise');
        $productCount = (clone $productPayments)->count();
        $receipts = $payments->latest('id')->paginate(20)->withQueryString();
        $membership = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot;
        $clinics = $organization->clinics()->where('status', 'active')->when($membership->clinic_id, fn ($q) => $q->whereKey($membership->clinic_id))->orderBy('name')->get();
        $simulationClinics = $collect ? $clinics->filter(fn ($clinic) => app(IntegrationManager::class)->simulationEnabledFor($organization, 'razorpay', $clinic))->modelKeys() : [];
        $counterSimulations = $this->scoped(DB::table('counter_payment_simulations'), $organization, $request)
            ->where('created_at', '>=', $day->utc())->where('created_at', '<', $day->addDay()->utc())
            ->latest('id')->limit(20)->get();
        $closings = DB::table('payment_day_closings')->where('organization_id', $organization->id)->when($membership->clinic_id, fn ($q) => $q->where('clinic_id', $membership->clinic_id))->latest('closing_date')->limit(10)->get();

        return response()->view('payments.index', compact('organization', 'day', 'zone', 'visits', 'receipts', 'total', 'productTotal', 'productCount', 'openLinks', 'simulations', 'counterSimulations', 'simulationClinics', 'clinics', 'closings'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, Organization $organization, int $visit)
    {
        return $this->record($request, $organization, $visit, false);
    }

    public function charge(Request $request, Organization $organization, int $visit)
    {
        return $this->record($request, $organization, $visit, true);
    }

    private function record(Request $request, Organization $organization, int $visit, bool $charge)
    {
        $data = $request->validate(['discount_points' => 'nullable|integer|between:0,1000000', 'cash_inr' => 'nullable|string|max:15', 'amount' => ['required', 'string', 'regex:/^(0|[1-9][0-9]{0,7})(\.[0-9]{1,2})?$/D'], 'received' => $charge ? 'prohibited' : 'accepted']);
        [$whole, $fraction] = array_pad(explode('.', $data['amount']), 2, '');
        $paise = (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
        if (! $paise) {
            return back()->withErrors(['amount' => 'Enter an amount greater than zero.']);
        }
        $clinicId = $this->visits($organization, $request)->whereKey($visit)->value('clinic_id');
        abort_if($clinicId === null, 404);
        $receipt = DB::transaction(function () use ($request, $organization, $visit, $paise, $charge, $clinicId) {
            $guard = app(PaymentDayGuard::class);
            $postedAt = $charge ? null : $guard->lockClinic($organization, $clinicId);
            $record = $this->visits($organization, $request)->where('clinic_id', $clinicId)->whereKey($visit)->lockForUpdate()->firstOrFail();
            $existing = DB::table('visit_payments')->where('appointment_request_id', $record->id)->first();
            if ($record->charge_paise !== null && (int) $record->charge_paise !== $paise) {
                throw ValidationException::withMessages(['amount' => 'Amount does not match the issued charge.']);
            }
            if (! $charge && DB::table('gateway_links')->where('appointment_request_id', $record->id)
                ->where('is_simulated', false)->whereIn('status', ['open', 'paid'])->exists()) {
                abort(409, 'This visit has an open or paid online checkout. Reconcile it before collecting cash.');
            }
            if ($charge) {
                abort_if($existing, 409, 'Visit already paid.');
                if ($record->charge_paise !== null) {
                    return null;
                }
                $record->forceFill(['charge_paise' => $paise, 'charged_at' => now()])->save();
                SecurityAuditLog::create([
                    'organization_id' => $organization->id, 'actor_user_id' => $request->user()->id,
                    'action' => 'payment.charge_issued', 'subject_type' => 'AppointmentRequest',
                    'subject_id' => (string) $record->id, 'metadata' => ['amount_paise' => $paise], 'ip_address' => $request->ip(),
                ]);

                return null;
            }
            if ($existing) {
                abort_unless((int) $existing->amount_paise + (int) $existing->discount_paise === $paise && (int) $existing->discount_points === (int) request('discount_points', 0) && $existing->channel === 'cash', 409, 'Payment already recorded.');

                return $existing->receipt;
            }
            $guard->assertOpen($organization, $clinicId, $postedAt);
            $receipt = (string) Str::uuid();
            $discount = BillDiscount::apply($organization, $record, 'treatment', $paise, $receipt);
            $paise -= $discount['discount_paise'];
            BillDiscount::confirm($paise);
            $id = DB::table('visit_payments')->insertGetId([...$discount,
                ...VisitRevenueSplit::snapshot($record, $paise),
                'organization_id' => $organization->id, 'clinic_id' => $record->clinic_id, 'patient_id' => $record->patient_id,
                'appointment_request_id' => $record->id, 'recorded_by' => $request->user()->id,
                'patient_name' => $record->patient_name, 'clinic_name' => $record->clinic->name,
                'slot' => $record->preferred_date->toDateString().' '.substr($record->preferred_time, 0, 5),
                'channel' => 'cash', 'account' => 'clinic:'.$record->clinic_id.':cash',
                'amount_paise' => $paise, 'paid_at' => $postedAt, 'receipt' => $receipt,
            ]);
            $rate = (int) data_get($organization->settings, 'loyalty.points_per_100_paise', 1);
            $points = intdiv($paise, 100) * $rate;
            abort_if($points > 2147483647, 422, 'Points exceed transaction limit.');
            if ($points > 0) {
                DB::table('loyalty_accounts')->insertOrIgnore(['organization_id' => $organization->id, 'clinic_id' => $record->clinic_id, 'patient_id' => $record->patient_id, 'points' => 0, 'created_at' => now(), 'updated_at' => now()]);
                DB::table('loyalty_accounts')->where(['organization_id' => $organization->id, 'patient_id' => $record->patient_id])->increment('points', $points, ['updated_at' => now()]);
                DB::table('loyalty_transactions')->insertOrIgnore(['organization_id' => $organization->id, 'patient_id' => $record->patient_id, 'source_id' => $id, 'source_type' => 'visit_payment', 'points' => $points, 'reason' => 'Visit payment', 'created_at' => now(), 'updated_at' => now()]);
            }
            SecurityAuditLog::create([
                'organization_id' => $organization->id, 'actor_user_id' => $request->user()->id,
                'action' => 'payment.cash_received', 'subject_type' => 'VisitPayment', 'subject_id' => (string) $id,
                'metadata' => ['receipt' => $receipt, 'amount_paise' => $paise], 'ip_address' => $request->ip(),
            ]);

            return $receipt;
        }, 3);

        if ($charge) {
            return back()->with('status', 'Visit charge issued.');
        }

        return redirect()->route('payments.receipt', [$organization->slug, $receipt]);
    }

    public function receipt(Request $request, Organization $organization, string $receipt)
    {
        $payment = $this->scoped(DB::table('visit_payments'), $organization, $request)->where('receipt', $receipt)->first();
        abort_unless($payment, 404);

        return response()->view('payments.receipt', compact('organization','payment'))->header('Cache-Control', 'private, no-store');
    }
}
