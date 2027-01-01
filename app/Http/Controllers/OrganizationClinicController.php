<?php

namespace App\Http\Controllers;

use App\Models\AppointmentRequest;
use App\Models\Clinic;
use App\Models\ClinicClosure;
use App\Models\DoctorAvailability;
use App\Models\Organization;
use App\Models\Role;
use App\Models\SecurityAuditLog;
use App\Services\BookingSlots;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrganizationClinicController extends Controller
{
    public function index(Organization $organization): View
    {
        $doctors = $organization->users()->wherePivot('is_active', true)->wherePivot('role_id', Role::where('organization_id', $organization->id)->where('key', 'doctor')->value('id'))->orderBy('name')->get();

        return view('organization.clinics', ['organization' => $organization, 'membership' => $organization->users()->whereKey(auth()->id())->firstOrFail()->pivot, 'clinics' => $organization->clinics()->orderBy('name')->get(), 'doctors' => $doctors, 'availability' => DoctorAvailability::where('organization_id', $organization->id)->with(['clinic'])->orderBy('weekday')->orderBy('starts_at')->get(), 'closures' => ClinicClosure::where('organization_id', $organization->id)->with('clinic')->orderBy('closed_on')->get()]);
    }

    public function store(Request $request, Organization $organization): RedirectResponse
    {
        $request->session()->flash('clinic_tab', 'add-user');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'alpha_dash', 'max:100', 'unique:clinics,slug,NULL,id,organization_id,'.$organization->id],
            'status' => ['required', 'in:active,inactive'],
            'phone' => ['nullable', 'string', 'max:25', 'regex:/^\\+[1-9][0-9]{6,14}$/D'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'doctor_limit' => ['nullable', 'integer', 'between:1,100'],
        ]);
        if (($data['doctor_limit'] ?? null) === null) unset($data['doctor_limit']);
        $settings = Arr::only($data, ['phone', 'email', 'address', 'city', 'postal_code', 'doctor_limit']);
        $organization->clinics()->create(Arr::only($data, ['name', 'slug', 'status']) + ['settings' => $settings]);

        return back()->with('status', 'Clinic added.');
    }

    public function update(Request $request, Organization $organization, Clinic $clinic): RedirectResponse
    {
        $request->session()->flash('clinic_edit_id', $clinic->id);
        $request->session()->flash('clinic_tab', 'users');
        abort_unless($clinic->organization_id === $organization->id, 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'alpha_dash', 'max:100', 'unique:clinics,slug,'.$clinic->id.',id,organization_id,'.$organization->id],
            'status' => ['required', 'in:active,inactive'],
            'phone' => ['nullable', 'string', 'max:25', 'regex:/^\\+[1-9][0-9]{6,14}$/D'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'doctor_limit' => ['nullable', 'integer', 'between:1,100'],
        ]);
        DB::transaction(function () use ($organization, $clinic, $data): void {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            abort_unless(auth()->user()->hasPermissionInOrganization('clinics.manage', $organization->id), 403);
            $locked = $organization->clinics()->lockForUpdate()->findOrFail($clinic->id);
            if (array_key_exists('doctor_limit', $data) && $data['doctor_limit'] === null) {
                unset($data['doctor_limit']);
            }
            $settings = array_merge($locked->settings ?? [], Arr::only($data, ['phone', 'email', 'address', 'city', 'postal_code', 'doctor_limit']));
            $locked->update(Arr::only($data, ['name', 'slug', 'status']) + ['settings' => $settings]);
            SecurityAuditLog::create(['organization_id'=>$organization->id,'actor_user_id'=>auth()->id(),'action'=>'clinic.updated','subject_type'=>Clinic::class,'subject_id'=>(string)$locked->id,'metadata'=>['fields'=>array_keys($data)]]);
        }, 3);

        return back()->with('status', 'Clinic updated.');
    }

    public function bookingPolicy(Request $request, Organization $organization, Clinic $clinic, BookingSlots $slots): RedirectResponse
    {
        $request->session()->flash('clinic_tab', 'roles');
        abort_unless($clinic->organization_id === $organization->id, 404);
        $data = $request->validate([
            'booking_duration_minutes' => ['required', 'integer', 'min:5', 'max:180'],
            'booking_horizon_months' => ['required', 'integer', 'min:1', 'max:24'],
            'booking_timezone' => ['required', 'string', 'max:64', 'timezone'],
        ]);
        DB::transaction(function () use ($request, $organization, $clinic, $data, $slots): void {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            $locked = $organization->clinics()->lockForUpdate()->findOrFail($clinic->id);
            abort_unless($request->user()->hasPermissionInOrganization('clinics.manage', $organization->id), 403);
            $membership = $organization->users()->whereKey($request->user()->id)->wherePivot('is_active', true)->firstOrFail()->pivot;
            abort_unless(! $membership->clinic_id || (int) $membership->clinic_id === (int) $locked->id, 404);
            $previousZone = $slots->timezone($locked);
            if ($previousZone !== $data['booking_timezone']) {
                if (AppointmentRequest::where('organization_id', $organization->id)->where('clinic_id', $locked->id)->whereIn('status', ['pending', 'confirmed', 'present'])->exists()) {
                    throw ValidationException::withMessages(['booking_timezone' => 'Resolve pending, confirmed and checked-in appointments before changing the timezone.']);
                }
                AppointmentRequest::where('organization_id', $organization->id)->where('clinic_id', $locked->id)->whereNull('booking_timezone')->update(['booking_timezone' => $previousZone]);
            }
            $before = ['booking_duration_minutes' => $slots->duration($locked), 'booking_horizon_months' => (int) data_get($locked->settings, 'booking_horizon_months', 6), 'booking_timezone' => $previousZone];
            $settings = $locked->settings ?? [];
            $settings['booking_duration_minutes'] = (int) $data['booking_duration_minutes'];
            $settings['booking_horizon_months'] = (int) $data['booking_horizon_months'];
            $settings['booking_timezone'] = $data['booking_timezone'];
            $locked->update(['settings' => $settings]);
            SecurityAuditLog::create([
                'organization_id' => $organization->id,
                'actor_user_id' => $request->user()->id,
                'action' => 'clinic.booking_policy_updated',
                'subject_type' => 'Clinic',
                'subject_id' => (string) $locked->id,
                'metadata' => ['before' => $before, 'after' => array_intersect_key($settings, $before)],
                'ip_address' => $request->ip(),
            ]);
        }, 3);

        return back()->with('status', 'Booking policy updated.');
    }

    public function availability(Request $request, Organization $organization): RedirectResponse
    {
        $request->session()->flash('clinic_tab', 'add-role');
        $data = $request->validate(['clinic_id' => 'required|integer', 'doctor_user_id' => 'required|integer', 'weekday' => 'required|integer|min:0|max:6', 'starts_at' => 'required|date_format:H:i', 'ends_at' => 'required|date_format:H:i|after:starts_at']);
        DB::transaction(function () use ($organization, $data): void {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            abort_unless(auth()->user()->hasPermissionInOrganization('clinics.manage', $organization->id), 403);
            $organization->clinics()->lockForUpdate()->findOrFail($data['clinic_id']);
            $doctorRoleId = Role::where('organization_id', $organization->id)->where('key', 'doctor')->value('id');
            $doctor = $doctorRoleId
                ? $organization->users()->whereKey($data['doctor_user_id'])->wherePivot('is_active', true)->wherePivot('role_id', $doctorRoleId)->first()
                : null;
            if (! $doctor || ($doctor->pivot->clinic_id && (int) $doctor->pivot->clinic_id !== (int) $data['clinic_id'])) {
                throw ValidationException::withMessages(['doctor_user_id' => 'Select an active doctor assigned to this clinic.']);
            }
            DoctorAvailability::updateOrCreate(['organization_id' => $organization->id, 'clinic_id' => $data['clinic_id'], 'doctor_user_id' => $data['doctor_user_id'], 'weekday' => $data['weekday'], 'starts_at' => $data['starts_at'], 'ends_at' => $data['ends_at']], ['is_active' => true]);
        }, 3);

        return back()->with('status', 'Doctor availability saved.');
    }

    public function availabilityStatus(Request $request, Organization $organization, DoctorAvailability $availability): RedirectResponse
    {
        abort_unless($availability->organization_id === $organization->id, 404);
        DB::transaction(function () use ($organization, $availability, $request): void {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            abort_unless(auth()->user()->hasPermissionInOrganization('clinics.manage', $organization->id), 403);
            $organization->clinics()->lockForUpdate()->findOrFail($availability->clinic_id);
            DoctorAvailability::where('organization_id', $organization->id)->findOrFail($availability->id)->update(['is_active' => $request->boolean('is_active')]);
        }, 3);
        $availability->refresh();

        return back()->with('status', $availability->is_active ? 'Availability activated.' : 'Availability paused.');
    }

    public function availabilityDelete(Organization $organization, DoctorAvailability $availability): RedirectResponse
    {
        abort_unless($availability->organization_id === $organization->id, 404);
        DB::transaction(function () use ($organization, $availability): void {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            abort_unless(auth()->user()->hasPermissionInOrganization('clinics.manage', $organization->id), 403);
            $organization->clinics()->lockForUpdate()->findOrFail($availability->clinic_id);
            DoctorAvailability::where('organization_id', $organization->id)->findOrFail($availability->id)->delete();
        }, 3);

        return back()->with('status', 'Availability removed.');
    }

    public function closure(Request $request, Organization $organization): RedirectResponse
    {
        $request->session()->flash('clinic_tab', 'closures');
        $data = $request->validate(['clinic_id' => 'required|integer', 'closed_on' => 'required|date|after_or_equal:today', 'reason' => 'nullable|string|max:200']);
        $data['closed_on'] = CarbonImmutable::parse($data['closed_on'])->toDateString();
        DB::transaction(function () use ($organization, $data): void {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            abort_unless(auth()->user()->hasPermissionInOrganization('clinics.manage', $organization->id), 403);
            $organization->clinics()->lockForUpdate()->findOrFail($data['clinic_id']);
            ClinicClosure::updateOrCreate(['organization_id' => $organization->id, 'clinic_id' => $data['clinic_id'], 'closed_on' => $data['closed_on']], ['reason' => $data['reason'] ?? null]);
        }, 3);

        return back()->with('status', 'Clinic closure saved.');
    }

    public function closureDelete(Organization $organization, ClinicClosure $closure): RedirectResponse
    {
        abort_unless($closure->organization_id === $organization->id, 404);
        DB::transaction(function () use ($organization, $closure): void {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            abort_unless(auth()->user()->hasPermissionInOrganization('clinics.manage', $organization->id), 403);
            $organization->clinics()->lockForUpdate()->findOrFail($closure->clinic_id);
            ClinicClosure::where('organization_id', $organization->id)->findOrFail($closure->id)->delete();
        }, 3);

        return back()->with('status', 'Clinic closure removed.');
    }
}
