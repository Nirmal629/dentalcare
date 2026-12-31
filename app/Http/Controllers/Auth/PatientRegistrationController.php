<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\Patient;
use App\Models\Role;
use App\Models\SecurityAuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PatientRegistrationController extends Controller
{
    public function create(Request $request): View
    {
        $organization = Organization::forWebsite($request->getHost());
        $clinics = $organization?->clinics()->where('status', 'active')->orderBy('name')->get() ?? collect();
        $patientRole = $organization
            ? Role::where('organization_id', $organization->id)->where('key', 'patient')->first()
            : null;

        return view('auth.patient-register', compact('organization', 'clinics', 'patientRole'));
    }

    public function store(Request $request): RedirectResponse
    {
        if (is_string($request->input('phone'))) {
            $request->merge(['phone' => preg_replace('/[\\s().-]+/', '', trim($request->input('phone')))]);
        }
        $organization = Organization::forWebsite($request->getHost());
        abort_unless($organization, 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'phone' => ['required', 'string', 'regex:/^\\+[1-9][0-9]{6,14}$/D'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'clinic_id' => ['required', 'integer'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);
        $clinic = $organization->clinics()
            ->where('status', 'active')
            ->whereKey($data['clinic_id'])
            ->first();
        if (! $clinic) {
            throw ValidationException::withMessages([
                'clinic_id' => 'Choose an active clinic from this website.',
            ]);
        }
        $patientRole = Role::where('organization_id', $organization->id)
            ->where('key', 'patient')
            ->first();
        if (! $patientRole) {
            throw ValidationException::withMessages([
                'clinic_id' => 'Patient registration is not configured for this clinic. Contact the clinic team.',
            ]);
        }

        DB::transaction(function () use ($request, $organization, $clinic, $patientRole, $data): void {
            $user = User::create([
                'name' => trim($data['name']),
                'email' => strtolower($data['email']),
                'phone' => $data['phone'],
                'password' => Hash::make($data['password']),
                'must_change_password' => false,
            ]);
            $organization->users()->attach($user->id, [
                'role_id' => $patientRole->id,
                'clinic_id' => $clinic->id,
                'is_active' => true,
            ]);

            do {
                $patientNumber = 'PT-'.Str::upper(Str::random(10));
            } while (Patient::where('organization_id', $organization->id)
                ->where('patient_number', $patientNumber)->exists());

            $patient = Patient::create([
                'organization_id' => $organization->id,
                'clinic_id' => $clinic->id,
                'patient_number' => $patientNumber,
                'portal_user_id' => $user->id,
                'full_name' => trim($data['name']),
                'phone' => trim($data['phone']),
                'email' => strtolower($data['email']),
                'status' => 'active',
            ]);

            SecurityAuditLog::create([
                'organization_id' => $organization->id,
                'actor_user_id' => $user->id,
                'action' => 'patient.portal_registered',
                'subject_type' => 'Patient',
                'subject_id' => (string) $patient->id,
                'metadata' => ['clinic_id' => $clinic->id],
                'ip_address' => $request->ip(),
            ]);
        }, 3);

        return redirect()->route('patient.login')
            ->with('status', 'Your account is ready. Sign in to open your patient portal.');
    }
}
