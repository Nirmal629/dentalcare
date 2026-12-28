<?php

namespace App\Http\Controllers;

use App\Models\Clinic;
use App\Models\DoctorAvailability;
use App\Models\Role;
use App\Models\ClinicClosure;
use App\Models\Organization;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrganizationClinicController extends Controller
{
    public function index(Organization $organization): View
    {
        $doctors = $organization->users()->wherePivot('is_active', true)->wherePivot('role_id', Role::where('organization_id', $organization->id)->where('key', 'doctor')->value('id'))->orderBy('name')->get();
        return view('organization.clinics', ['organization' => $organization, 'clinics' => $organization->clinics()->orderBy('name')->get(), 'doctors' => $doctors, 'availability' => DoctorAvailability::where('organization_id',$organization->id)->with(['clinic'])->orderBy('weekday')->orderBy('starts_at')->get(), 'closures' => ClinicClosure::where('organization_id',$organization->id)->with('clinic')->orderBy('closed_on')->get()]);
    }

    public function store(Request $request, Organization $organization): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'alpha_dash', 'max:100', 'unique:clinics,slug,NULL,id,organization_id,'.$organization->id],
            'status' => ['required', 'in:active,inactive'],
        ]);
        $organization->clinics()->create($data);

        return back()->with('status', 'Clinic added.');
    }

    public function update(Request $request, Organization $organization, Clinic $clinic): RedirectResponse
    {
        abort_unless($clinic->organization_id === $organization->id, 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'alpha_dash', 'max:100', 'unique:clinics,slug,'.$clinic->id.',id,organization_id,'.$organization->id],
            'status' => ['required', 'in:active,inactive'],
        ]);
        DB::transaction(function () use ($organization, $clinic, $data): void {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            abort_unless(auth()->user()->hasPermissionInOrganization('clinics.manage', $organization->id), 403);
            $organization->clinics()->lockForUpdate()->findOrFail($clinic->id)->update($data);
        }, 3);

        return back()->with('status', 'Clinic updated.');
    }

    public function availability(Request $request, Organization $organization): RedirectResponse
    {
        $data = $request->validate(['clinic_id'=>'required|integer','doctor_user_id'=>'required|integer','weekday'=>'required|integer|min:0|max:6','starts_at'=>'required|date_format:H:i','ends_at'=>'required|date_format:H:i|after:starts_at']);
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
            DoctorAvailability::updateOrCreate(['organization_id'=>$organization->id,'clinic_id'=>$data['clinic_id'],'doctor_user_id'=>$data['doctor_user_id'],'weekday'=>$data['weekday'],'starts_at'=>$data['starts_at'],'ends_at'=>$data['ends_at']], ['is_active'=>true]);
        }, 3);
        return back()->with('status','Doctor availability saved.');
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
        $data = $request->validate(['clinic_id'=>'required|integer','closed_on'=>'required|date|after_or_equal:today','reason'=>'nullable|string|max:200']);
        $data['closed_on'] = CarbonImmutable::parse($data['closed_on'])->toDateString();
        DB::transaction(function () use ($organization, $data): void {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            abort_unless(auth()->user()->hasPermissionInOrganization('clinics.manage', $organization->id), 403);
            $organization->clinics()->lockForUpdate()->findOrFail($data['clinic_id']);
            ClinicClosure::updateOrCreate(['organization_id'=>$organization->id,'clinic_id'=>$data['clinic_id'],'closed_on'=>$data['closed_on']],['reason'=>$data['reason']??null]);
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
