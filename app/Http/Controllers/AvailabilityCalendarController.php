<?php
namespace App\Http\Controllers;
use App\Models\AppointmentRequest;
use App\Models\Clinic;
use App\Models\DoctorAvailability;
use App\Models\Organization;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;
class AvailabilityCalendarController extends Controller
{
    public function workspace(Request $request, Organization $organization, Clinic $clinic): View { abort_unless($clinic->organization_id === $organization->id,404); abort_unless($request->user()->hasPermissionInOrganization('clinics.manage',$organization->id) || $request->user()->hasPermissionInOrganization('appointments.view',$organization->id),403); return view('appointments.calendar',compact('organization','clinic')); }
    public function public(Request $request, Organization $organization, Clinic $clinic): View { abort_unless($clinic->organization_id === $organization->id,404); return view('appointments.calendar',compact('organization','clinic')); }
    public function events(Request $request, Organization $organization, Clinic $clinic)
    {
        abort_unless($clinic->organization_id === $organization->id,404);
        $from=CarbonImmutable::parse($request->query('start',today()->toDateString()))->startOfDay(); $to=CarbonImmutable::parse($request->query('end',$from->addMonth()->toDateString()))->endOfDay(); $events=[];
        foreach(DoctorAvailability::where('organization_id',$organization->id)->where('clinic_id',$clinic->id)->where('is_active',true)->with('doctor')->get() as $window){for($day=$from;$day->lte($to);$day=$day->addDay()){if($day->dayOfWeek===$window->weekday)$events[]=['title'=>'Available · '.$window->doctor->name.' · '.substr($window->starts_at,0,5).'–'.substr($window->ends_at,0,5),'start'=>$day->toDateString().'T'.substr($window->starts_at,0,5),'end'=>$day->toDateString().'T'.substr($window->ends_at,0,5),'className'=>'calendar-available'];}}
        foreach(AppointmentRequest::where('organization_id',$organization->id)->where('clinic_id',$clinic->id)->whereBetween('preferred_date',[$from->toDateString(),$to->toDateString()])->whereIn('status',['pending','confirmed','present'])->with('doctor')->get() as $appointment)$events[]=['title'=>'Booked · '.($appointment->doctor?->name ?? 'Unassigned').' · '.substr($appointment->preferred_time,0,5).' · '.ucfirst($appointment->status),'start'=>$appointment->preferred_date->toDateString().'T'.substr($appointment->preferred_time,0,5),'className'=>'calendar-booked'];
        return response()->json($events);
    }
}
