<?php

namespace App\Http\Controllers;

use App\Models\AppointmentRequest;
use App\Models\Organization;
use App\Models\Patient;
use App\Models\SecurityAuditLog;
use App\Models\SimulatedPaymentTransaction;
use App\Services\IntegrationManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GatewayController extends Controller
{
    public function checkout(Request $request, int $visit, IntegrationManager $integrations)
    {
        $organization = app('currentOrganization');
        $reference = DB::transaction(function () use ($organization, $visit, $request, $integrations): string {
            $record = AppointmentRequest::query()
                ->where('organization_id', $organization->id)
                ->whereKey($visit)
                ->when($organization->pivot->clinic_id, fn ($query, $clinicId) => $query->where('clinic_id', $clinicId))
                ->where('status', 'completed')
                ->where('charge_paise', '>', 0)
                ->whereHas('clinic', fn ($query) => $query->where('status', 'active'))
                ->lockForUpdate()
                ->firstOrFail();

            $record->patient()->where('portal_user_id', $request->user()->id)
                ->where('status', 'active')
                ->where('organization_id', $organization->id)
                ->where('clinic_id', $record->clinic_id)
                ->lockForUpdate()
                ->firstOrFail();
            abort_if($record->payment()->exists(), 409);

            $clinic = $record->clinic;
            abort_unless($integrations->simulationEnabledFor($organization, 'razorpay', $clinic), 503,
                'Online checkout is unavailable. No external request was made.');

            $links = DB::table('gateway_links')->where('organization_id', $organization->id)
                ->where('appointment_request_id', $record->id)
                ->whereIn('status', ['open', 'pending', 'failed', 'simulated_success'])
                ->orderByDesc('id')
                ->lockForUpdate()
                ->get();
            abort_if($links->contains(fn ($link) => ! $link->is_simulated && $link->status === 'open'), 409,
                'A legacy live checkout is still open and must be reconciled before another checkout.');
            $existing = $links->first(fn ($link) => $link->is_simulated && $link->mode === 'simulation');
            if ($existing) {
                abort_unless((int) $existing->initiator_id === (int) $request->user()->id, 409);

                return $existing->reference;
            }

            $execution = $integrations->simulateOperation(
                $organization,
                'razorpay',
                $clinic,
                'payment_checkout_created',
                'success',
                $request->user(),
                $request->ip(),
            );
            $reference = (string) Str::uuid();
            DB::table('gateway_links')->insert([
                'organization_id' => $organization->id,
                'clinic_id' => $record->clinic_id,
                'patient_id' => $record->patient_id,
                'appointment_request_id' => $record->id,
                'initiator_id' => $request->user()->id,
                'amount_paise' => $record->charge_paise,
                'account' => 'simulation',
                'reference' => $reference,
                'link_id' => 'sim_'.Str::lower(Str::random(24)),
                'url' => encrypt(route('patient.checkout.simulation.show', $reference)),
                'status' => 'open',
                'mode' => 'simulation',
                'is_simulated' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            SecurityAuditLog::create([
                'organization_id' => $organization->id,
                'actor_user_id' => $request->user()->id,
                'action' => 'payment.simulation_checkout_created',
                'subject_type' => 'IntegrationExecution',
                'subject_id' => (string) $execution->id,
                'metadata' => ['reference' => $reference, 'amount_paise' => (int) $record->charge_paise],
                'ip_address' => $request->ip(),
            ]);

            return $reference;
        }, 3);

        return redirect()->route('patient.checkout.simulation.show', $reference, 303)
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function showSimulationCheckout(Request $request, string $reference, IntegrationManager $integrations)
    {
        $organization = app('currentOrganization');
        $link = DB::table('gateway_links')->where('organization_id', $organization->id)
            ->where('reference', $reference)->where('is_simulated', true)->where('mode', 'simulation')->firstOrFail();
        $visit = $this->ownedVisit($link, $organization, $request);
        abort_unless($integrations->simulationEnabledFor($organization, 'razorpay', $visit->clinic), 503,
            'This simulated checkout is disabled. No payment was collected.');
        $transaction = SimulatedPaymentTransaction::query()->where('gateway_link_id', $link->id)->first();

        return response()->view('patient.simulated-checkout', compact('organization', 'link', 'visit', 'transaction'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function simulateCheckout(Request $request, string $reference, IntegrationManager $integrations)
    {
        $data = $request->validate(['outcome' => ['required', 'in:success,pending,failure']]);
        $organization = app('currentOrganization');

        DB::transaction(function () use ($request, $reference, $organization, $integrations, $data): void {
            $link = DB::table('gateway_links')->where('organization_id', $organization->id)
                ->where('reference', $reference)->lockForUpdate()->firstOrFail();
            abort_unless($link->is_simulated && $link->mode === 'simulation' && $link->account === 'simulation', 404);
            $visit = $this->ownedVisit($link, $organization, $request, true);
            abort_if($visit->payment()->exists(), 409, 'A real payment has already settled this visit.');

            $transaction = SimulatedPaymentTransaction::query()
                ->where('gateway_link_id', $link->id)->lockForUpdate()->first();
            if ($transaction?->status === 'simulated_success') {
                abort_unless($data['outcome'] === 'success', 409, 'This simulation has already completed.');

                return;
            }

            $execution = $integrations->simulateOperation(
                $organization,
                'razorpay',
                $visit->clinic,
                'payment_checkout',
                $data['outcome'],
                $request->user(),
                $request->ip(),
            );
            $status = match ($data['outcome']) {
                'success' => 'simulated_success',
                'pending' => 'pending',
                default => 'failed',
            };
            $simulation = $transaction ?? new SimulatedPaymentTransaction([
                'organization_id' => $link->organization_id,
                'clinic_id' => $link->clinic_id,
                'patient_id' => $link->patient_id,
                'appointment_request_id' => $link->appointment_request_id,
                'gateway_link_id' => $link->id,
            ]);
            $simulation->fill([
                'integration_execution_id' => $execution->id,
                'reference' => (string) Str::uuid(),
                'amount_paise' => $link->amount_paise,
                'status' => $status,
                'simulated_at' => $data['outcome'] === 'success' ? now() : null,
            ])->save();
            DB::table('gateway_links')->where('id', $link->id)->update([
                'status' => $status,
                'updated_at' => now(),
            ]);
            SecurityAuditLog::create([
                'organization_id' => $organization->id,
                'actor_user_id' => $request->user()->id,
                'action' => 'payment.simulated_'.$data['outcome'],
                'subject_type' => 'SimulatedPaymentTransaction',
                'subject_id' => (string) $simulation->id,
                'metadata' => ['reference' => $simulation->reference, 'amount_paise' => (int) $link->amount_paise],
                'ip_address' => $request->ip(),
            ]);
        }, 3);

        return redirect()->route('patient.checkout.simulation.show', $reference)
            ->with('status', 'Simulation outcome recorded. No payment was collected and the visit balance is unchanged.');
    }

    public function reconcile(Request $request, Organization $organization, int $visit)
    {
        $membership = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot;
        $record = AppointmentRequest::query()->where('organization_id', $organization->id)->whereKey($visit)
            ->when($membership->clinic_id, fn ($query) => $query->where('clinic_id', $membership->clinic_id))
            ->firstOrFail();
        $link = DB::table('gateway_links')->where('organization_id', $organization->id)
            ->where('appointment_request_id', $record->id)->where('status', 'open')->latest('id')->first();
        abort_unless($link, 404);
        abort_unless(! $link->is_simulated, 409, 'Simulated checkouts are not reconciled as actual gateway payments.');

        abort(503, 'Live gateway reconciliation is unavailable. No external request was made.');
    }

    public function webhook(Request $request, int $clinic)
    {
        abort(503, 'Live gateway webhook processing is unavailable. No payment was recorded.');
    }

    private function ownedVisit(object $link, Organization $organization, Request $request, bool $lock = false): AppointmentRequest
    {
        $patientQuery = Patient::query()->whereKey($link->patient_id)
            ->where('organization_id', $organization->id)
            ->where('clinic_id', $link->clinic_id)
            ->where('portal_user_id', $request->user()->id)
            ->where('status', 'active');
        if ($lock) {
            $patientQuery->lockForUpdate();
        }
        $patientQuery->firstOrFail();

        $query = AppointmentRequest::query()->where('organization_id', $organization->id)
            ->where('clinic_id', $link->clinic_id)
            ->where('patient_id', $link->patient_id)
            ->where('status', 'completed')->where('charge_paise', $link->amount_paise)
            ->whereHas('clinic', fn ($clinicQuery) => $clinicQuery->where('status', 'active'));
        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->with('clinic')->findOrFail($link->appointment_request_id);
    }
}
