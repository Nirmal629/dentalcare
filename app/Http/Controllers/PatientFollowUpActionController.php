<?php

namespace App\Http\Controllers;

use App\Models\AppointmentRequest;
use App\Models\Organization;
use App\Models\SecurityAuditLog;
use App\Services\BookingSlots;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PatientFollowUpActionController extends Controller
{
    public function show(Request $request, Organization $organization, AppointmentRequest $appointmentRequest, BookingSlots $slots): View
    {
        $this->authorizeLink($request, $organization, $appointmentRequest);

        $followUpDateBounds = $slots->followUpDateBounds($appointmentRequest->clinic);

        return view('appointments.follow-up-manage', compact('organization', 'appointmentRequest', 'followUpDateBounds'));
    }

    public function cancel(Request $request, Organization $organization, AppointmentRequest $appointmentRequest): RedirectResponse
    {
        DB::transaction(function () use ($request, $organization, $appointmentRequest): void {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            $organization->clinics()->lockForUpdate()->findOrFail($appointmentRequest->clinic_id);
            $locked = AppointmentRequest::whereKey($appointmentRequest->id)->lockForUpdate()->firstOrFail();
            $this->authorizeLink($request, $organization, $locked);
            $locked->update(['status' => 'cancelled', 'reminder_action' => 'cancelled', 'reminder_action_at' => now()]);
            $this->audit($request, $organization, $locked, 'patient.follow_up_cancelled', ['reference' => $locked->reference]);
        });

        return redirect()->route('appointments.followups.result')->with('followup_organization_id', $organization->id)->with('followup_result', 'Your follow-up request was cancelled.');
    }

    public function reschedule(Request $request, Organization $organization, AppointmentRequest $appointmentRequest, BookingSlots $slots): RedirectResponse
    {
        $data = $request->validate([
            'preferred_date' => ['required', 'date'],
            'preferred_time' => ['required', 'date_format:H:i'],
        ]);
        $data['preferred_date'] = CarbonImmutable::parse($data['preferred_date'])->toDateString();

        DB::transaction(function () use ($request, $organization, $appointmentRequest, $data, $slots): void {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            $clinic = $organization->clinics()->lockForUpdate()->findOrFail($appointmentRequest->clinic_id);
            $locked = AppointmentRequest::whereKey($appointmentRequest->id)->lockForUpdate()->firstOrFail();
            $this->authorizeLink($request, $organization, $locked);
            [$minDate, $maxDate] = $slots->followUpDateBounds($clinic);
            if ($data['preferred_date'] < $minDate || $data['preferred_date'] > $maxDate) {
                throw ValidationException::withMessages(['preferred_date' => "Choose a date between $minDate and $maxDate."]);
            }
            $available = $locked->doctor_user_id
                ? $slots->available($organization, $clinic, $data['preferred_date'], $locked->doctor_user_id, $locked->id)
                : [];
            if ($clinic->status !== 'active' || ! in_array($data['preferred_time'], $available, true)) {
                throw ValidationException::withMessages(['preferred_time' => 'That doctor is unavailable at the requested time.']);
            }
            $previousDate = $locked->preferred_date->toDateString();
            $previousTime = substr($locked->preferred_time, 0, 5);
            $locked->update([
                'preferred_date' => $data['preferred_date'],
                'preferred_time' => $data['preferred_time'],
                'booking_duration_minutes' => $slots->duration($clinic),
                'booking_timezone' => $slots->timezone($clinic),
                'status' => 'pending',
                'confirmed_at' => null,
                'handled_by' => null,
                'reminder_action' => 'rescheduled',
                'reminder_action_at' => now(),
                'reminder_token_version' => $locked->reminder_token_version + 1,
            ]);
            $this->audit($request, $organization, $locked, 'patient.follow_up_reschedule_requested', [
                'reference' => $locked->reference,
                'previous_date' => $previousDate,
                'previous_time' => $previousTime,
                'requested_date' => $data['preferred_date'],
                'requested_time' => $data['preferred_time'],
            ]);
        });

        return redirect()->route('appointments.followups.result')->with('followup_organization_id', $organization->id)->with('followup_result', 'Your new preferred time was sent to the clinic for confirmation.');
    }

    public function result(): View
    {
        abort_unless(session()->has('followup_result'), 404);

        return view('appointments.follow-up-result', ['organization' => Organization::find(session('followup_organization_id'))]);
    }

    private function authorizeLink(Request $request, Organization $organization, AppointmentRequest $appointmentRequest): void
    {
        abort_unless($request->hasValidSignature(false), 403);
        abort_unless((int) $appointmentRequest->organization_id === (int) $organization->id, 404);
        abort_unless($appointmentRequest->request_type === 'follow_up', 404);
        abort_unless((int) $request->query('version', -1) === (int) $appointmentRequest->reminder_token_version, 403);
        abort_unless($appointmentRequest->status === 'confirmed' && $appointmentRequest->reminder_action === null, 409, 'This follow-up link has already been used or the appointment has changed.');
    }

    private function audit(Request $request, Organization $organization, AppointmentRequest $appointmentRequest, string $action, array $metadata): void
    {
        SecurityAuditLog::create([
            'organization_id' => $organization->id,
            'actor_user_id' => null,
            'action' => $action,
            'subject_type' => 'AppointmentRequest',
            'subject_id' => (string) $appointmentRequest->id,
            'metadata' => $metadata,
            'ip_address' => $request->ip(),
        ]);
    }
}
