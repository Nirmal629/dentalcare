<?php

namespace App\Http\Controllers;

use App\Models\AppointmentRequest;
use App\Models\Organization;
use App\Models\SecurityAuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PatientFollowUpActionController extends Controller
{
    public function show(Request $request, Organization $organization, AppointmentRequest $appointmentRequest): View
    {
        $this->authorizeLink($request, $organization, $appointmentRequest);

        return view('appointments.follow-up-manage', compact('organization', 'appointmentRequest'));
    }

    public function cancel(Request $request, Organization $organization, AppointmentRequest $appointmentRequest): RedirectResponse
    {
        DB::transaction(function () use ($request, $organization, $appointmentRequest): void {
            $locked = AppointmentRequest::whereKey($appointmentRequest->id)->lockForUpdate()->firstOrFail();
            $this->authorizeLink($request, $organization, $locked);
            $locked->update(['status' => 'cancelled', 'reminder_action' => 'cancelled', 'reminder_action_at' => now()]);
            $this->audit($request, $organization, $locked, 'patient.follow_up_cancelled', ['reference' => $locked->reference]);
        });

        return redirect()->route('appointments.followups.result')->with('followup_organization_id', $organization->id)->with('followup_result', 'Your follow-up request was cancelled.');
    }

    public function reschedule(Request $request, Organization $organization, AppointmentRequest $appointmentRequest): RedirectResponse
    {
        $data = $request->validate([
            'preferred_date' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:+12 months'],
            'preferred_time' => ['required', 'date_format:H:i'],
        ]);

        DB::transaction(function () use ($request, $organization, $appointmentRequest, $data): void {
            $locked = AppointmentRequest::whereKey($appointmentRequest->id)->lockForUpdate()->firstOrFail();
            $this->authorizeLink($request, $organization, $locked);
            $collision = AppointmentRequest::where('organization_id', $organization->id)->where('clinic_id', $locked->clinic_id)->where('doctor_user_id', $locked->doctor_user_id)->whereDate('preferred_date', $data['preferred_date'])->where('preferred_time', $data['preferred_time'])->whereIn('status', ['confirmed', 'present'])->where('id', '!=', $locked->id)->exists();
            abort_if($collision, 422, 'That doctor is unavailable at the requested time.');
            $previousDate = $locked->preferred_date->toDateString();
            $previousTime = substr($locked->preferred_time, 0, 5);
            $locked->update([
                'preferred_date' => $data['preferred_date'],
                'preferred_time' => $data['preferred_time'],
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
