<?php

namespace App\Http\Controllers;

use App\Models\AppointmentRequest;
use App\Models\Organization;
use App\Models\SecurityAuditLog;
use App\Models\Patient;
use App\Models\Role;
use App\Notifications\PatientCheckedIn;
use App\Services\BookingSlots;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrganizationAppointmentRequestController extends Controller
{
    public function index(Organization $organization): View
    {
        $membership = $organization->users()->whereKey(auth()->id())->firstOrFail()->pivot;
        $doctors = $organization->users()->join('roles', 'roles.id', '=', 'organization_user.role_id')
            ->where('roles.organization_id', $organization->id)->where('roles.key', 'doctor')->where('organization_user.is_active', true)
            ->when($membership->clinic_id, fn ($query) => $query->where(fn ($scope) => $scope->whereNull('organization_user.clinic_id')->orWhere('organization_user.clinic_id', $membership->clinic_id)))
            ->select('users.id', 'users.name')->orderBy('users.name')->get();
        $requests = AppointmentRequest::where('organization_id', $organization->id);
        if ($membership->clinic_id) $requests->where('clinic_id', $membership->clinic_id);
        $counts = [
            'total' => (clone $requests)->count(),
            'pending' => (clone $requests)->where('status', 'pending')->count(),
            'confirmed' => (clone $requests)->where('status', 'confirmed')->count(),
            'present' => (clone $requests)->where('status', 'present')->count(),
        ];
        $canManagePatients = auth()->user()->hasPermissionInOrganization('patients.manage', $organization->id);
        return view('organization.appointments', [
            'organization' => $organization,
            'requests' => $requests->with(['clinic', 'doctor', 'patient'])->latest()->paginate(30),
            'doctors' => $doctors,
            'counts' => $counts,
            'canManagePatients' => $canManagePatients,
            'canCheckIn' => in_array(Role::whereKey($membership->role_id)->value('key'), ['front-desk', 'super-admin'], true) && auth()->user()->hasPermissionInOrganization('appointments.checkin', $organization->id),
        ]);
    }

    public function update(Request $request, Organization $organization, AppointmentRequest $appointmentRequest, BookingSlots $slots): RedirectResponse
    {
        abort_unless($appointmentRequest->organization_id === $organization->id, 404);
        $membership = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot;
        abort_unless(! $membership->clinic_id || (int) $membership->clinic_id === (int) $appointmentRequest->clinic_id, 404);
        $data = $request->validate([
            'status' => ['required', 'in:confirmed,cancelled,no_show'],
            'doctor_user_id' => ['required_if:status,confirmed', 'nullable', 'integer'],
            'patient_number' => ['nullable', 'string', 'max:24'],
        ]);
        if (! empty($data['patient_number'])) abort_unless($request->user()->hasPermissionInOrganization('patients.manage', $organization->id), 403);
        DB::transaction(function () use ($request, $organization, $appointmentRequest, $data, $slots): void {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            $clinic = $organization->clinics()->lockForUpdate()->findOrFail($appointmentRequest->clinic_id);
            $locked = AppointmentRequest::whereKey($appointmentRequest->id)->lockForUpdate()->firstOrFail();
            $membership = $organization->users()->whereKey($request->user()->id)->wherePivot('is_active', true)->firstOrFail()->pivot;
            abort_unless(! $membership->clinic_id || (int) $membership->clinic_id === (int) $locked->clinic_id, 404);
            abort_unless((int) $locked->organization_id === (int) $organization->id, 404);
            abort_unless($request->user()->hasPermissionInOrganization('appointments.view', $organization->id), 403);
            if (! empty($data['patient_number'])) {
                abort_unless($request->user()->hasPermissionInOrganization('patients.manage', $organization->id), 403);
            }
            if ($data['status'] === 'confirmed') {
                abort_unless($locked->status === 'pending', 409, 'Only pending requests can be confirmed.');
            } elseif ($data['status'] === 'cancelled') {
                abort_unless(in_array($locked->status, ['pending', 'confirmed'], true), 409, 'Only pending or confirmed appointments can be cancelled.');
            } else {
                abort_unless($locked->status === 'confirmed', 409, 'Only confirmed appointments can be marked as no-show.');
                $timezone = $locked->booking_timezone ?? $slots->timezone($clinic);
                $scheduled = CarbonImmutable::parse($locked->preferred_date->toDateString().' '.substr($locked->preferred_time, 0, 5), $timezone);
                if (now($timezone)->lessThanOrEqualTo($scheduled)) {
                    throw ValidationException::withMessages(['status' => 'An appointment can only be marked as no-show after its scheduled time.']);
                }
            }
            if ($data['status'] === 'confirmed') {
                $doctorRoleId = Role::where('organization_id', $organization->id)->where('key', 'doctor')->value('id');
                $doctorMembership = $doctorRoleId
                    ? $organization->users()->whereKey($data['doctor_user_id'])->wherePivot('is_active', true)->wherePivot('role_id', $doctorRoleId)->first()
                    : null;
                if (! $doctorMembership || ($doctorMembership->pivot->clinic_id && (int) $doctorMembership->pivot->clinic_id !== (int) $clinic->id)) {
                    throw ValidationException::withMessages(['doctor_user_id' => 'Select an active doctor assigned to this clinic.']);
                }
                $available = $slots->available($organization, $clinic, $locked->preferred_date->toDateString(), (int) $data['doctor_user_id'], $locked->id, $locked->booking_duration_minutes ?? 30);
                if ($clinic->status !== 'active' || ! in_array(substr($locked->preferred_time, 0, 5), $available, true)) {
                    throw ValidationException::withMessages(['doctor_user_id' => 'The doctor or clinic is not available at that time.']);
                }
            }
            $patientId = $locked->patient_id;

            if ($data['status'] === 'confirmed' && ! empty($data['patient_number'])) {
                $patient = Patient::where('organization_id', $organization->id)
                    ->where('clinic_id', $locked->clinic_id)
                    ->where('patient_number', strtoupper(trim($data['patient_number'])))
                    ->firstOrFail();
                $patientId = $patient->id;
            } elseif ($data['status'] === 'confirmed' && ! $patientId && $request->user()->hasPermissionInOrganization('patients.manage', $organization->id)) {
                do {
                    $patientNumber = 'PT-'.Str::upper(Str::random(10));
                } while (Patient::where('organization_id', $organization->id)->where('patient_number', $patientNumber)->exists());
                $patient = Patient::create([
                    'organization_id' => $organization->id,
                    'clinic_id' => $locked->clinic_id,
                    'patient_number' => $patientNumber,
                    'full_name' => $locked->patient_name,
                    'phone' => $locked->patient_phone,
                    'email' => $locked->patient_email,
                    'status' => 'active',
                ]);
                $patientId = $patient->id;
                SecurityAuditLog::create([
                    'organization_id' => $organization->id,
                    'actor_user_id' => $request->user()->id,
                    'action' => 'patient.created_from_appointment',
                    'subject_type' => 'Patient',
                    'subject_id' => (string) $patient->id,
                    'metadata' => ['patient_number' => $patient->patient_number, 'appointment_reference' => $locked->reference],
                    'ip_address' => $request->ip(),
                ]);
            }

            $locked->update([
                'patient_id' => $patientId,
                'status' => $data['status'],
                'confirmed_at' => $data['status'] === 'confirmed' ? now() : $locked->confirmed_at,
                'doctor_user_id' => $data['status'] === 'confirmed' ? $data['doctor_user_id'] : $locked->doctor_user_id,
                'handled_by' => $request->user()->id,
                'reminder_action' => $locked->request_type === 'follow_up' ? null : $locked->reminder_action,
                'reminder_action_at' => $locked->request_type === 'follow_up' ? null : $locked->reminder_action_at,
            ]);
            SecurityAuditLog::create([
                'organization_id' => $organization->id,
                'actor_user_id' => $request->user()->id,
                'action' => 'appointment_request.'.$data['status'],
                'subject_type' => 'AppointmentRequest',
                'subject_id' => (string) $locked->id,
                'metadata' => ['reference' => $locked->reference, 'patient_id' => $patientId],
                'ip_address' => $request->ip(),
            ]);
        }, 3);

        return back()->with('status', $data['status'] === 'confirmed'
            ? 'Appointment request updated. Contact the patient with the confirmed details.'
            : 'Appointment status updated.');
    }

    public function checkIn(Request $request, Organization $organization, AppointmentRequest $appointmentRequest, BookingSlots $slots): RedirectResponse
    {
        abort_unless($appointmentRequest->organization_id === $organization->id, 404);
        $membership = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot;
        abort_unless(! $membership->clinic_id || (int) $membership->clinic_id === (int) $appointmentRequest->clinic_id, 404);
        DB::transaction(function () use ($appointmentRequest, $request, $organization, $slots): void {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            $clinic = $organization->clinics()->lockForUpdate()->findOrFail($appointmentRequest->clinic_id);
            $lockedRequest = AppointmentRequest::whereKey($appointmentRequest->id)->lockForUpdate()->firstOrFail();
            $membership = $organization->users()->whereKey($request->user()->id)->wherePivot('is_active', true)->firstOrFail()->pivot;
            abort_unless(! $membership->clinic_id || (int) $membership->clinic_id === (int) $lockedRequest->clinic_id, 404);
            abort_unless(Role::whereKey($membership->role_id)->where('organization_id', $organization->id)->whereIn('key', ['front-desk', 'super-admin'])->exists()
                && $request->user()->hasPermissionInOrganization('appointments.checkin', $organization->id), 403);
            abort_unless($lockedRequest->status === 'confirmed' && $lockedRequest->doctor_user_id, 409, 'Only a confirmed appointment assigned to a doctor can be checked in.');
            $timezone = $lockedRequest->booking_timezone ?? $slots->timezone($clinic);
            if ($lockedRequest->preferred_date->toDateString() > now($timezone)->toDateString()) {
                throw ValidationException::withMessages(['check_in' => 'Check-in is available on or after the appointment date.']);
            }
            $doctor = $lockedRequest->doctor;
            abort_unless($doctor, 409, 'The assigned doctor is unavailable. Contact an administrator.');
            $lockedRequest->update(['status' => 'present', 'checked_in_at' => now(), 'handled_by' => $request->user()->id]);
            try {
                $doctor->notify(new PatientCheckedIn($lockedRequest));
            } catch (QueryException $exception) {
                Log::error('Check-in notification could not be stored.', ['appointment_id' => $lockedRequest->id, 'organization_id' => $lockedRequest->organization_id]);
                throw ValidationException::withMessages(['check_in' => 'Check-in was not saved because the doctor notification could not be stored. Please retry or contact an administrator.']);
            }
            SecurityAuditLog::create([
                'organization_id' => $lockedRequest->organization_id,
                'actor_user_id' => $request->user()->id,
                'action' => 'appointment.patient_checked_in',
                'subject_type' => 'AppointmentRequest',
                'subject_id' => (string) $lockedRequest->id,
                'metadata' => ['reference' => $lockedRequest->reference, 'doctor_user_id' => $lockedRequest->doctor_user_id],
                'ip_address' => $request->ip(),
            ]);
        }, 3);

        return back()->with('status', 'Patient checked in. The assigned doctor was notified.');
    }
}
