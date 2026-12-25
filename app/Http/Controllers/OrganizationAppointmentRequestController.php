<?php

namespace App\Http\Controllers;

use App\Models\AppointmentRequest;
use App\Models\Organization;
use App\Models\SecurityAuditLog;
use App\Models\Patient;
use App\Models\Role;
use App\Notifications\PatientCheckedIn;
use App\Models\DoctorAvailability;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrganizationAppointmentRequestController extends Controller
{
    public function index(Organization $organization): View
    {
        $membership = $organization->users()->whereKey(auth()->id())->firstOrFail()->pivot;
        $doctors = $organization->users()->join('roles', 'roles.id', '=', 'organization_user.role_id')->where('roles.key', 'doctor')->where('organization_user.is_active', true)->select('users.id', 'users.name')->orderBy('users.name')->get();
        if ($membership->clinic_id) $doctors = $doctors->filter(fn ($doctor) => $organization->users()->whereKey($doctor->id)->wherePivot('clinic_id', $membership->clinic_id)->exists())->values();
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

    public function update(Request $request, Organization $organization, AppointmentRequest $appointmentRequest): RedirectResponse
    {
        abort_unless($appointmentRequest->organization_id === $organization->id, 404);
        $membership = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot;
        abort_unless(! $membership->clinic_id || (int) $membership->clinic_id === (int) $appointmentRequest->clinic_id, 404);
        $data = $request->validate([
            'status' => ['required', 'in:confirmed,cancelled'],
            'doctor_user_id' => ['required_if:status,confirmed', 'nullable', 'integer'],
            'patient_number' => ['nullable', 'string', 'max:24'],
        ]);
        if ($data['status'] === 'confirmed') {
            $doctorRoleId = Role::where('organization_id', $organization->id)->where('key', 'doctor')->value('id');
            $doctorMembership = $doctorRoleId
                ? $organization->users()->whereKey($data['doctor_user_id'])->wherePivot('is_active', true)->wherePivot('role_id', $doctorRoleId)->first()
                : null;
            abort_unless($doctorMembership, 422, 'Select an active doctor in this organization.');
            abort_unless(! $doctorMembership->pivot->clinic_id || (int) $doctorMembership->pivot->clinic_id === (int) $appointmentRequest->clinic_id, 422, 'Select a doctor assigned to this clinic.');
            $hasSchedule = DoctorAvailability::where('organization_id', $organization->id)->where('clinic_id', $appointmentRequest->clinic_id)->where('doctor_user_id', $data['doctor_user_id'])->exists();
            if ($hasSchedule) {
                $slot = CarbonImmutable::parse($appointmentRequest->preferred_date->toDateString().' '.substr($appointmentRequest->preferred_time, 0, 5));
                $available = DoctorAvailability::where('organization_id', $organization->id)->where('clinic_id', $appointmentRequest->clinic_id)->where('doctor_user_id', $data['doctor_user_id'])->where('weekday', $slot->dayOfWeek)->where('is_active', true)->where('starts_at', '<=', $slot->format('H:i:s'))->where('ends_at', '>', $slot->format('H:i:s'))->exists();
                abort_unless($available, 422, 'The doctor is not available at that time.');
            }
            $doctorBusy = AppointmentRequest::where('organization_id', $organization->id)
                ->where('clinic_id', $appointmentRequest->clinic_id)
                ->where('doctor_user_id', $data['doctor_user_id'])
                ->whereDate('preferred_date', $appointmentRequest->preferred_date)
                ->where('preferred_time', $appointmentRequest->preferred_time)
                ->whereIn('status', ['confirmed', 'present'])
                ->where('id', '!=', $appointmentRequest->id)
                ->exists();
            abort_unless(! $doctorBusy, 422, 'That doctor already has a visit at this time.');
        }
        if (! empty($data['patient_number'])) abort_unless($request->user()->hasPermissionInOrganization('patients.manage', $organization->id), 403);
        DB::transaction(function () use ($request, $organization, $appointmentRequest, $data): void {
            $locked = AppointmentRequest::whereKey($appointmentRequest->id)->lockForUpdate()->firstOrFail();
            abort_unless((int) $locked->organization_id === (int) $organization->id && $locked->status === 'pending', 409, 'Only pending requests can be confirmed or cancelled.');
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
                'confirmed_at' => $data['status'] === 'confirmed' ? now() : null,
                'doctor_user_id' => $data['status'] === 'confirmed' ? $data['doctor_user_id'] : null,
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
        });

        return back()->with('status', 'Appointment request updated. Contact the patient with the confirmed details.');
    }

    public function checkIn(Request $request, Organization $organization, AppointmentRequest $appointmentRequest): RedirectResponse
    {
        abort_unless($appointmentRequest->organization_id === $organization->id, 404);
        $membership = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot;
        abort_unless(! $membership->clinic_id || (int) $membership->clinic_id === (int) $appointmentRequest->clinic_id, 404);
        \Illuminate\Support\Facades\DB::transaction(function () use ($appointmentRequest, $request): void {
            $lockedRequest = AppointmentRequest::whereKey($appointmentRequest->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedRequest->status === 'confirmed' && $lockedRequest->doctor_user_id, 409, 'Only a confirmed appointment assigned to a doctor can be checked in.');
            $lockedRequest->update(['status' => 'present', 'checked_in_at' => now(), 'handled_by' => $request->user()->id]);
            $lockedRequest->doctor?->notify(new PatientCheckedIn($lockedRequest));
        });
        SecurityAuditLog::create([
            'organization_id' => $organization->id,
            'actor_user_id' => $request->user()->id,
            'action' => 'appointment.patient_checked_in',
            'subject_type' => 'AppointmentRequest',
            'subject_id' => (string) $appointmentRequest->id,
            'metadata' => ['reference' => $appointmentRequest->reference, 'doctor_user_id' => $appointmentRequest->doctor_user_id],
            'ip_address' => $request->ip(),
        ]);

        return back()->with('status', 'Patient checked in. The assigned doctor was notified.');
    }
}
