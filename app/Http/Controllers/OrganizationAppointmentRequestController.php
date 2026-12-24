<?php

namespace App\Http\Controllers;

use App\Models\AppointmentRequest;
use App\Models\Organization;
use App\Models\SecurityAuditLog;
use App\Models\Role;
use App\Notifications\PatientCheckedIn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        return view('organization.appointments', [
            'organization' => $organization,
            'requests' => $requests->with(['clinic', 'doctor'])->latest()->paginate(30),
            'doctors' => $doctors,
            'counts' => $counts,
            'canCheckIn' => in_array(Role::whereKey($membership->role_id)->value('key'), ['front-desk', 'super-admin'], true) && auth()->user()->hasPermissionInOrganization('appointments.checkin', $organization->id),
        ]);
    }

    public function update(Request $request, Organization $organization, AppointmentRequest $appointmentRequest): RedirectResponse
    {
        abort_unless($appointmentRequest->organization_id === $organization->id, 404);
        $membership = $organization->users()->whereKey($request->user()->id)->firstOrFail()->pivot;
        abort_unless(! $membership->clinic_id || (int) $membership->clinic_id === (int) $appointmentRequest->clinic_id, 404);
        $data = $request->validate(['status' => ['required', 'in:confirmed,cancelled'], 'doctor_user_id' => ['required_if:status,confirmed', 'nullable', 'integer']]);
        if ($data['status'] === 'confirmed') {
            $doctorRoleId = Role::where('organization_id', $organization->id)->where('key', 'doctor')->value('id');
            $doctorMembership = $doctorRoleId
                ? $organization->users()->whereKey($data['doctor_user_id'])->wherePivot('is_active', true)->wherePivot('role_id', $doctorRoleId)->first()
                : null;
            abort_unless($doctorMembership, 422, 'Select an active doctor in this organization.');
            abort_unless(! $doctorMembership->pivot->clinic_id || (int) $doctorMembership->pivot->clinic_id === (int) $appointmentRequest->clinic_id, 422, 'Select a doctor assigned to this clinic.');
        }
        abort_unless($appointmentRequest->status === 'pending', 409, 'Only pending requests can be confirmed or cancelled.');
        $appointmentRequest->update([
            'status' => $data['status'],
            'confirmed_at' => $data['status'] === 'confirmed' ? now() : null,
            'doctor_user_id' => $data['status'] === 'confirmed' ? $data['doctor_user_id'] : null,
            'handled_by' => $request->user()->id,
            'reminder_action' => $appointmentRequest->request_type === 'follow_up' ? null : $appointmentRequest->reminder_action,
            'reminder_action_at' => $appointmentRequest->request_type === 'follow_up' ? null : $appointmentRequest->reminder_action_at,
        ]);
        SecurityAuditLog::create([
            'organization_id' => $organization->id,
            'actor_user_id' => $request->user()->id,
            'action' => 'appointment_request.'.$data['status'],
            'subject_type' => 'AppointmentRequest',
            'subject_id' => (string) $appointmentRequest->id,
            'metadata' => ['reference' => $appointmentRequest->reference],
            'ip_address' => $request->ip(),
        ]);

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
