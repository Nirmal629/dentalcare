<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\Patient;
use App\Models\SecurityAuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PatientDirectoryController extends Controller
{
    public function index(Request $request, Organization $organization): View
    {
        $perPage = min(max((int) $request->integer('per_page', 25), 10), 100);
        $clinicId = $this->membershipClinicId($request, $organization);
        $patients = Patient::query()->where('organization_id', $organization->id)
            ->when($clinicId, fn ($query) => $query->where('clinic_id', $clinicId))
            ->when($request->filled('q'), function ($query) use ($request): void {
                $term = trim((string) $request->query('q'));
                $query->where(function ($search) use ($term): void {
                    $search->where('patient_number', 'like', '%'.$term.'%')
                        ->orWhere('full_name', 'like', '%'.$term.'%')
                        ->orWhere('phone', 'like', '%'.$term.'%')
                        ->orWhere('email', 'like', '%'.$term.'%');
                });
            })
            ->with('clinic')
            ->withCount('appointmentRequests')
            ->orderBy('full_name')
            ->paginate($perPage)
            ->withQueryString();

        return view('organization.patients.index', [
            'organization' => $organization,
            'patients' => $patients,
            'canManagePatients' => $request->user()->hasPermissionInOrganization('patients.manage', $organization->id),
            'clinics' => $this->availableClinics($request, $organization),
            'navItems' => $this->navigation($organization),
        ]);
    }

    public function create(Request $request, Organization $organization): View
    {
        return view('organization.patients.form', [
            'organization' => $organization,
            'patient' => null,
            'clinics' => $this->availableClinics($request, $organization),
            'navItems' => $this->navigation($organization),
        ]);
    }

    public function store(Request $request, Organization $organization): RedirectResponse
    {
        $data = $this->validated($request, $organization);
        $patient = DB::transaction(function () use ($request, $organization, $data): Patient {
            $patient = Patient::create($data + ['patient_number' => $this->nextPatientNumber($organization), 'status' => 'active']);
            $this->audit($request, $organization, $patient, 'patient.created');
            return $patient;
        });

        return redirect()->route('organization.patients.show', [$organization->slug, $patient->id])->with('status', 'Patient profile created.');
    }

    public function show(Request $request, Organization $organization, int $patient): View
    {
        $profile = $this->authorizedPatient($request, $organization, $patient);
        $profile->load('clinic');

        return view('organization.patients.show', [
            'organization' => $organization,
            'patient' => $profile,
            'appointments' => $profile->appointmentRequests()->with(['doctor', 'clinic'])->latest('preferred_date')->paginate(20),
            'canManagePatients' => $request->user()->hasPermissionInOrganization('patients.manage', $organization->id),
            'navItems' => $this->navigation($organization),
        ]);
    }

    public function update(Request $request, Organization $organization, int $patient): RedirectResponse
    {
        $profile = $this->authorizedPatient($request, $organization, $patient);
        $data = $this->validated($request, $organization, $profile);
        DB::transaction(function () use ($request, $organization, $profile, $data): void {
            $profile->update($data);
            $this->audit($request, $organization, $profile, 'patient.profile_updated');
        });

        return back()->with('status', 'Patient profile updated.');
    }

    public function portal(Request $request, Organization $organization, int $patient)
    {
        $profile = $this->authorizedPatient($request, $organization, $patient);
        $data = $request->validate([
            'operation' => 'required|in:link,revoke',
            'account_email' => 'required_if:operation,link|nullable|email|max:255',
            'verified' => 'accepted',
        ]);
        DB::transaction(function () use ($request, $organization, $profile, $data) {
            $locked = Patient::whereKey($profile->id)->where('organization_id', $organization->id)
                ->where('clinic_id', $profile->clinic_id)->lockForUpdate()->firstOrFail();
            $previous = $locked->portal_user_id;
            if ($data['operation'] === 'revoke') {
                abort_unless($previous, 409);
                $locked->portal_user_id = null;
            } else {
                abort_if($previous || $locked->status !== 'active', 409);
                $account = $organization->users()->join('roles', 'roles.id', '=', 'organization_user.role_id')
                    ->where('roles.organization_id', $organization->id)->where('roles.key', 'patient')
                    ->wherePivot('is_active', true)->where('users.email', strtolower($data['account_email']))
                    ->where(fn ($q) => $q->whereNull('organization_user.clinic_id')->orWhere('organization_user.clinic_id', $locked->clinic_id))
                    ->lockForUpdate()->first(['users.*']);
                if (! $account || Patient::where('organization_id', $organization->id)->where('clinic_id', $locked->clinic_id)
                    ->where('portal_user_id', $account->id)->exists()) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['account_email' => 'Choose an available patient account for this clinic.']);
                }
                $locked->portal_user_id = $account->id;
            }
            $locked->save();
            SecurityAuditLog::create([
                'organization_id' => $organization->id, 'actor_user_id' => $request->user()->id,
                'action' => $previous ? 'patient.portal_revoked' : 'patient.portal_linked',
                'subject_type' => 'Patient', 'subject_id' => (string) $locked->id,
                'metadata' => ['account_id' => $previous ?? $locked->portal_user_id], 'ip_address' => $request->ip(),
            ]);
        }, 3);

        return back()->with('status', 'Patient portal access updated.');
    }

    private function validated(Request $request, Organization $organization, ?Patient $patient = null): array
    {
        $clinicId = $patient?->clinic_id;
        $data = $request->validate([
            'clinic_id' => [$patient ? 'prohibited' : 'required', 'integer'],
            'full_name' => ['required', 'string', 'max:160'],
            'phone' => ['required', 'string', 'max:32', 'regex:/^[0-9+() .-]{7,32}$/'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        $clinicId ??= (int) $data['clinic_id'];
        $clinic = $organization->clinics()->whereKey($clinicId)->firstOrFail();
        $membershipClinicId = $request->user()->organizations()->whereKey($organization->id)->firstOrFail()->pivot->clinic_id;
        abort_unless(! $membershipClinicId || (int) $membershipClinicId === (int) $clinic->id, 404);

        return [
            'organization_id' => $organization->id,
            'clinic_id' => $clinic->id,
            'full_name' => trim($data['full_name']),
            'phone' => trim($data['phone']),
            'email' => isset($data['email']) ? strtolower(trim($data['email'])) : null,
        ];
    }

    private function authorizedPatient(Request $request, Organization $organization, int $patientId): Patient
    {
        $profile = Patient::where('organization_id', $organization->id)->whereKey($patientId)->firstOrFail();
        $clinicId = $this->membershipClinicId($request, $organization);
        abort_unless(! $clinicId || (int) $clinicId === (int) $profile->clinic_id, 404);
        return $profile;
    }

    private function membershipClinicId(Request $request, Organization $organization): ?int
    {
        $membership = $request->user()->organizations()->whereKey($organization->id)->firstOrFail();
        return $membership->pivot->clinic_id ? (int) $membership->pivot->clinic_id : null;
    }

    private function availableClinics(Request $request, Organization $organization)
    {
        $clinicId = $this->membershipClinicId($request, $organization);
        return $organization->clinics()->where('status', 'active')->when($clinicId, fn ($query) => $query->whereKey($clinicId))->orderBy('name')->get();
    }

    private function nextPatientNumber(Organization $organization): string
    {
        do {
            $number = 'PT-'.Str::upper(Str::random(10));
        } while (Patient::where('organization_id', $organization->id)->where('patient_number', $number)->exists());

        return $number;
    }

    private function audit(Request $request, Organization $organization, Patient $patient, string $action): void
    {
        SecurityAuditLog::create([
            'organization_id' => $organization->id,
            'actor_user_id' => $request->user()->id,
            'action' => $action,
            'subject_type' => 'Patient',
            'subject_id' => (string) $patient->id,
            'metadata' => ['patient_number' => $patient->patient_number],
            'ip_address' => $request->ip(),
        ]);
    }

    private function navigation(Organization $organization): array
    {
        $items = [
            ['label' => 'Overview', 'url' => route('organization.dashboard', $organization->slug)],
        ];
        $items[] = ['label' => 'Patients', 'url' => route('organization.patients.index', $organization->slug), 'active' => request()->routeIs('organization.patients.*')];
        if (request()->user()->hasPermissionInOrganization('appointments.view', $organization->id)) {
            $items[] = ['label' => 'Appointment requests', 'url' => route('organization.appointments.index', $organization->slug)];
        }
        $items[] = ['label' => 'Public website', 'url' => route('home')];
        return $items;
    }
}
