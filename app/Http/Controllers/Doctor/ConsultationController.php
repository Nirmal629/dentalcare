<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\AppointmentRequest;
use App\Models\Consultation;
use App\Models\Organization;
use App\Models\Role;
use App\Models\SecurityAuditLog;
use App\Services\BookingSlots;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ConsultationController extends Controller
{
    public function edit(Organization $organization, AppointmentRequest $appointmentRequest, BookingSlots $slots): View
    {
        $clinicScope = $this->authorizeAppointment($organization, $appointmentRequest);
        return view('doctor.consultation', [
            'organization' => $organization,
            'appointmentRequest' => $appointmentRequest,
            'followUpDateBounds' => $slots->followUpDateBounds($appointmentRequest->clinic),
            'consultation' => Consultation::where('appointment_request_id', $appointmentRequest->id)->first(),
            'patientHistory' => $appointmentRequest->patient_id
                ? Consultation::query()->where('doctor_user_id', auth()->id())
                    ->when($clinicScope, fn ($query) => $query->where('clinic_id', $clinicScope))
                    ->where('appointment_request_id', '!=', $appointmentRequest->id)
                    ->whereHas('appointmentRequest', fn ($query) => $query->where('patient_id', $appointmentRequest->patient_id)->where('organization_id', $organization->id))
                    ->with(['appointmentRequest.clinic'])
                    ->orderByDesc('completed_at')->limit(10)->get()
                : collect(),
            'navItems' => [['label' => 'Overview', 'url' => route('doctor.dashboard')], ['label' => 'Waiting patients', 'url' => route('doctor.waiting'), 'active' => true]],
        ]);
    }

    public function store(Request $request, Organization $organization, AppointmentRequest $appointmentRequest, BookingSlots $slots): RedirectResponse
    {
        $this->authorizeAppointment($organization, $appointmentRequest);
        $input = $request->all();
        foreach (['treatments', 'prescriptions'] as $field) {
            if (isset($input[$field]) && is_array($input[$field])) {
                $input[$field] = array_filter($input[$field], fn ($item) => ! is_array($item) || collect($item)->contains(fn ($value) => filled($value)));
            }
        }
        $data = Validator::make($input, [
            'diagnosis' => ['required', 'string', 'max:20000'],
            'treatments' => ['nullable', 'array', 'max:20'],
            'treatments.*' => ['array'],
            'treatments.*.name' => ['required', 'string', 'max:160'],
            'treatments.*.notes' => ['nullable', 'string', 'max:500'],
            'recommendations' => ['nullable', 'string', 'max:20000'],
            'medicines' => ['nullable', 'string', 'max:20000'],
            'prescriptions' => ['nullable', 'array', 'max:20'],
            'prescriptions.*' => ['array'],
            'prescriptions.*.name' => ['required', 'string', 'max:160'],
            'prescriptions.*.dosage' => ['nullable', 'string', 'max:80'],
            'prescriptions.*.frequency' => ['nullable', 'string', 'max:80'],
            'prescriptions.*.duration' => ['nullable', 'string', 'max:80'],
            'follow_up_date' => ['nullable', 'date'],
            'follow_up_time' => ['nullable', 'date_format:H:i', 'required_with:follow_up_date'],
            'follow_up_consent' => ['sometimes', 'accepted'],
        ])->validate();
        if (! empty($data['follow_up_date'])) {
            $data['follow_up_date'] = \Carbon\CarbonImmutable::parse($data['follow_up_date'])->toDateString();
        }
        if (! empty($data['follow_up_date']) && ! $request->boolean('follow_up_consent')) {
            return back()->withErrors(['follow_up_consent' => 'Record the patientâ€™s agreement before creating a follow-up request.'])->withInput();
        }

        DB::transaction(function () use ($request, $organization, $appointmentRequest, $data, $slots): void {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            $clinic = $organization->clinics()->lockForUpdate()->findOrFail($appointmentRequest->clinic_id);
            $lockedAppointment = AppointmentRequest::whereKey($appointmentRequest->id)->lockForUpdate()->firstOrFail();
            $this->authorizeAppointment($organization, $lockedAppointment);
            $membership = $organization->users()->whereKey($request->user()->id)->wherePivot('is_active', true)->firstOrFail()->pivot;
            abort_unless((! $membership->clinic_id || (int) $membership->clinic_id === (int) $clinic->id)
                && Role::whereKey($membership->role_id)->where('organization_id', $organization->id)->where('key', 'doctor')->exists()
                && $request->user()->hasPermissionInOrganization('consultations.manage', $organization->id), 403);
            $visit = Consultation::where('appointment_request_id', $appointmentRequest->id)->lockForUpdate()->first();
            abort_if($visit && $visit->doctor_user_id !== $request->user()->id, 404);
            $visit ??= new Consultation([
                'organization_id' => $organization->id,
                'clinic_id' => $appointmentRequest->clinic_id,
                'appointment_request_id' => $appointmentRequest->id,
                'doctor_user_id' => $request->user()->id,
            ]);
            $visit->fill([
                'diagnosis' => $data['diagnosis'],
                'treatment_items' => array_values(array_filter($data['treatments'] ?? [], fn ($item) => filled($item['name'] ?? null))),
                'recommendations' => $data['recommendations'] ?? null,
                'medicines' => $data['medicines'] ?? null,
                'prescription_items' => array_values(array_filter($data['prescriptions'] ?? [], fn ($item) => filled($item['name'] ?? null))),
                'status' => 'completed',
                'completed_at' => $visit->completed_at ?? now(),
            ]);
            $visit->save();
            $lockedAppointment->update(['status' => 'completed']);

            $followUpRecorded = false;
            if (! empty($data['follow_up_date'])) {
                [$minDate, $maxDate] = $slots->followUpDateBounds($clinic);
                if ($data['follow_up_date'] < $minDate || $data['follow_up_date'] > $maxDate) {
                    throw ValidationException::withMessages(['follow_up_date' => "Choose a date between $minDate and $maxDate."]);
                }
                $followUp = AppointmentRequest::where('parent_appointment_request_id', $lockedAppointment->id)->lockForUpdate()->first();
                $followUpDateChanged = ! $followUp
                    || $followUp->preferred_date->toDateString() !== $data['follow_up_date']
                    || substr($followUp->preferred_time, 0, 5) !== $data['follow_up_time'];
                abort_if($followUp && $followUp->status !== 'pending' && $followUpDateChanged, 409, 'This follow-up has already been confirmed or handled. Ask Front Desk to arrange a change.');
                if (! $followUp || $followUp->status === 'pending') {
                    $duration = $followUp && ! $followUpDateChanged ? ($followUp->booking_duration_minutes ?? 30) : $slots->duration($clinic);
                    $available = $slots->available($organization, $clinic, $data['follow_up_date'], $request->user()->id, $followUp?->id, $duration);
                    if ($clinic->status !== 'active' || ! in_array($data['follow_up_time'], $available, true)) {
                        throw ValidationException::withMessages(['follow_up_time' => 'The doctor is not available at that follow-up time.']);
                    }
                }

                if (! $followUp || $followUp->status === 'pending') {
                    $followUp ??= new AppointmentRequest([
                        'organization_id' => $organization->id,
                        'clinic_id' => $lockedAppointment->clinic_id,
                        'patient_id' => $lockedAppointment->patient_id,
                        'doctor_user_id' => $request->user()->id,
                        'reference' => 'FU-'.Str::upper(Str::random(12)),
                        'request_type' => 'follow_up',
                        'parent_appointment_request_id' => $lockedAppointment->id,
                        'patient_name' => $lockedAppointment->patient_name,
                        'patient_email' => $lockedAppointment->patient_email,
                        'patient_phone' => $lockedAppointment->patient_phone,
                        'service_key' => $lockedAppointment->service_key,
                        'status' => 'pending',
                        'contact_consent_at' => now(),
                    ]);
                    $followUp->fill([
                        'preferred_date' => $data['follow_up_date'],
                        'preferred_time' => $data['follow_up_time'],
                        'contact_consent_at' => now(),
                    ]);
                    if ($followUpDateChanged) {
                        $followUp->fill([
                            'booking_duration_minutes' => $slots->duration($clinic),
                            'booking_timezone' => $slots->timezone($clinic),
                        ]);
                    }
                    $followUp->save();
                    $visit->update([
                        'follow_up_date' => $data['follow_up_date'],
                        'follow_up_time' => $data['follow_up_time'],
                        'follow_up_consented_at' => now(),
                    ]);
                    $followUpRecorded = $followUpDateChanged;
                }
            }

            SecurityAuditLog::create([
                'organization_id' => $organization->id,
                'actor_user_id' => $request->user()->id,
                'action' => 'consultation.completed',
                'subject_type' => 'Consultation',
                'subject_id' => (string) $visit->id,
                'metadata' => ['appointment_reference' => $appointmentRequest->reference],
                'ip_address' => $request->ip(),
            ]);
            if ($followUpRecorded) {
                SecurityAuditLog::create([
                    'organization_id' => $organization->id,
                    'actor_user_id' => $request->user()->id,
                    'action' => 'consultation.follow_up_requested',
                    'subject_type' => 'AppointmentRequest',
                    'subject_id' => (string) $followUp->id,
                    'metadata' => ['parent_reference' => $appointmentRequest->reference],
                    'ip_address' => $request->ip(),
                ]);
            }
            if ($lockedAppointment->patient_email && ! DB::table('consultation_message_outbox')->where('consultation_id', $visit->id)->exists()) {
                try {
                    DB::table('consultation_message_outbox')->insert([
                        'organization_id' => $organization->id,
                        'consultation_id' => $visit->id,
                        'recipient' => $lockedAppointment->patient_email,
                        'status' => 'queued',
                        'queued_at' => now(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } catch (QueryException $exception) {
                    Log::error('Consultation message could not be queued.', ['appointment_id' => $lockedAppointment->id, 'organization_id' => $organization->id]);
                    throw ValidationException::withMessages(['consultation' => 'The consultation was not saved because its message could not be queued. Please retry or contact an administrator.']);
                }
            }
        });

        return redirect()->route('doctor.consultations.edit', [$organization->slug, $appointmentRequest->id])->with('status', 'Consultation saved.');
    }
    public function print(Organization $organization, AppointmentRequest $appointmentRequest): View
    {
        $this->authorizeAppointment($organization, $appointmentRequest);
        $consultation = Consultation::where('appointment_request_id',$appointmentRequest->id)->firstOrFail();
        return view('doctor.prescription-print', compact('organization','appointmentRequest','consultation'));
    }

    private function authorizeAppointment(Organization $organization, AppointmentRequest $appointmentRequest): ?int
    {
        abort_unless($appointmentRequest->organization_id === $organization->id, 404);
        abort_unless($appointmentRequest->doctor_user_id === auth()->id(), 404);
        $membership = $organization->users()->whereKey(auth()->id())->wherePivot('is_active', true)->firstOrFail()->pivot;
        abort_if($membership->clinic_id && (int) $membership->clinic_id !== (int) $appointmentRequest->clinic_id, 404);
        abort_unless(in_array($appointmentRequest->status, ['present', 'completed'], true), 409, 'The patient must be checked in before consultation.');

        return $membership->clinic_id ? (int) $membership->clinic_id : null;
    }
}

