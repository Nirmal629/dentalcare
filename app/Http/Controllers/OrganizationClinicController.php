<?php

namespace App\Http\Controllers;

use App\Models\Clinic;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrganizationClinicController extends Controller
{
    public function index(Organization $organization): View
    {
        return view('organization.clinics', ['organization' => $organization, 'clinics' => $organization->clinics()->orderBy('name')->get()]);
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
}
