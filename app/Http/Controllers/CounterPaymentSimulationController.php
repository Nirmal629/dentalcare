<?php

namespace App\Http\Controllers;

use App\Models\AppointmentRequest;
use App\Models\Organization;
use App\Models\SecurityAuditLog;
use App\Services\IntegrationManager;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CounterPaymentSimulationController extends Controller
{
    public function store(Request $request, Organization $organization, int $visit, IntegrationManager $integrations): RedirectResponse
    {
        try {
            $reference = DB::transaction(function () use ($request, $organization, $visit, $integrations): string {
                Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
                $membership = $organization->users()->whereKey($request->user()->id)->wherePivot('is_active', true)->firstOrFail()->pivot;
                abort_unless($request->user()->hasPermissionInOrganization('payments.view', $organization->id)
                    && $request->user()->hasPermissionInOrganization('payments.collect', $organization->id), 403);
                $clinicId = AppointmentRequest::where('organization_id', $organization->id)
                    ->when($membership->clinic_id, fn ($query) => $query->where('clinic_id', $membership->clinic_id))
                    ->whereKey($visit)->value('clinic_id');
                abort_if($clinicId === null, 404);
                $clinic = $organization->clinics()->lockForUpdate()->findOrFail($clinicId);
                abort_unless($clinic->status === 'active' && $integrations->simulationEnabledFor($organization, 'razorpay', $clinic), 503,
                    'Counter payment simulation is unavailable. No payment was collected.');

                $record = AppointmentRequest::where('organization_id', $organization->id)
                    ->where('clinic_id', $clinic->id)->whereKey($visit)->where('status', 'completed')
                    ->where('charge_paise', '>', 0)
                    ->whereHas('patient', fn ($query) => $query->where('organization_id', $organization->id)
                        ->where('clinic_id', $clinic->id)->where('status', 'active'))
                    ->lockForUpdate()->firstOrFail();
                abort_if($record->payment()->exists(), 409, 'This visit has already been paid.');
                abort_if(DB::table('gateway_links')->where('appointment_request_id', $record->id)
                    ->where('is_simulated', false)->whereIn('status', ['open', 'paid'])->exists(), 409,
                    'A live checkout must be reconciled before using this visit.');
                $existing = DB::table('counter_payment_simulations')->where('appointment_request_id', $record->id)->first();
                if ($existing) {
                    return $existing->reference;
                }

                $execution = $integrations->simulateOperation($organization, 'razorpay', $clinic, 'counter_payment',
                    'success', $request->user(), $request->ip());
                $reference = (string) Str::uuid();
                $id = DB::table('counter_payment_simulations')->insertGetId([
                    'organization_id' => $organization->id,
                    'clinic_id' => $clinic->id,
                    'patient_id' => $record->patient_id,
                    'appointment_request_id' => $record->id,
                    'integration_execution_id' => $execution->id,
                    'reference' => $reference,
                    'amount_paise' => $record->charge_paise,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                SecurityAuditLog::create([
                    'organization_id' => $organization->id,
                    'actor_user_id' => $request->user()->id,
                    'action' => 'payment.counter_simulated_success',
                    'subject_type' => 'CounterPaymentSimulation',
                    'subject_id' => (string) $id,
                    'metadata' => ['reference' => $reference, 'amount_paise' => (int) $record->charge_paise],
                    'ip_address' => $request->ip(),
                ]);

                return $reference;
            }, 3);
        } catch (QueryException $exception) {
            Log::error('Counter payment simulation could not be saved.', [
                'organization_id' => $organization->id,
                'visit_id' => $visit,
                'sql_state' => $exception->getCode(),
            ]);

            return back()->withErrors(['simulation' => 'Simulation could not be saved. No money was collected; please retry.']);
        }

        return back()->with('status', "Simulation succeeded (reference $reference). No money was collected; the visit balance remains due.");
    }
}
