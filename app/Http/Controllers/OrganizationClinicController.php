<?php

namespace App\Http\Controllers;

use App\Models\Clinic;
use App\Models\DoctorAvailability;
use App\Models\Role;
use App\Models\ClinicClosure;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrganizationClinicController extends Controller
{
    public function index(Organization $organization): View
    {
        $doctors = $organization->users()->wherePivot('is_active', true)->wherePivot('role_id', Role::where('key','doctor')->value('id'))->orderBy('name')->get();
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
        $clinic->update($data);

        return back()->with('status', 'Clinic updated.');
    }

    public function availability(Request $request, Organization $organization): RedirectResponse
    {
        $data = $request->validate(['clinic_id'=>'required|integer','doctor_user_id'=>'required|integer','weekday'=>'required|integer|min:0|max:6','starts_at'=>'required|date_format:H:i','ends_at'=>'required|date_format:H:i|after:starts_at']);
        abort_unless($organization->clinics()->whereKey($data['clinic_id'])->exists(), 404);
        abort_unless($organization->users()->whereKey($data['doctor_user_id'])->wherePivot('is_active',true)->exists(), 404);
        DoctorAvailability::updateOrCreate(['organization_id'=>$organization->id,'clinic_id'=>$data['clinic_id'],'doctor_user_id'=>$data['doctor_user_id'],'weekday'=>$data['weekday'],'starts_at'=>$data['starts_at'],'ends_at'=>$data['ends_at']], ['is_active'=>true]);
        return back()->with('status','Doctor availability saved.');
    }

    public function availabilityStatus(Request $request, Organization $organization, DoctorAvailability $availability): RedirectResponse
    {
        abort_unless($availability->organization_id === $organization->id, 404);
        $availability->update(['is_active' => $request->boolean('is_active')]);
        return back()->with('status', $availability->is_active ? 'Availability activated.' : 'Availability paused.');
    }
    public function availabilityDelete(Organization $organization, DoctorAvailability $availability): RedirectResponse { abort_unless($availability->organization_id === $organization->id,404); $availability->delete(); return back()->with('status','Availability removed.'); }
    public function closure(Request $request, Organization $organization): RedirectResponse { $data=$request->validate(['clinic_id'=>'required|integer','closed_on'=>'required|date|after_or_equal:today','reason'=>'nullable|string|max:200']); abort_unless($organization->clinics()->whereKey($data['clinic_id'])->exists(),404); ClinicClosure::updateOrCreate(['organization_id'=>$organization->id,'clinic_id'=>$data['clinic_id'],'closed_on'=>$data['closed_on']],['reason'=>$data['reason']??null]); return back()->with('status','Clinic closure saved.'); }
    public function closureDelete(Organization $organization, ClinicClosure $closure): RedirectResponse { abort_unless($closure->organization_id === $organization->id,404); $closure->delete(); return back()->with('status','Clinic closure removed.'); }
}
