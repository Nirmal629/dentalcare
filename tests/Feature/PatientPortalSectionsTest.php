<?php

namespace Tests\Feature;

use App\Models\{AppointmentRequest,Consultation,Patient,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientPortalSectionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_sections_filter_clinical_records_and_revoked_patient_cannot_print(): void
    {
        $this->seed();
        $user = User::whereEmail('patient@demo.test')->firstOrFail();
        $profile = Patient::wherePortalUserId($user->id)->firstOrFail();
        $visit = AppointmentRequest::wherePatientId($profile->id)->firstOrFail();
        $visit->update(['status'=>'completed']);
        $record = Consultation::create([
            'organization_id'=>$visit->organization_id, 'clinic_id'=>$visit->clinic_id,
            'appointment_request_id'=>$visit->id, 'doctor_user_id'=>$visit->doctor_user_id,
            'diagnosis'=>'Synthetic diagnosis', 'prescription_items'=>[['name'=>'Synthetic medicine','dosage'=>'Synthetic dose']],
            'treatment_items'=>[['name'=>'Synthetic treatment']], 'completed_at'=>now(), 'status'=>'completed',
        ]);
        $this->actingAs($user);
        foreach (['appointments','consultations','products','invoices'] as $section) {
            $this->get(route('patient.section',$section))->assertOk();
        }
        $this->get(route('patient.section','prescriptions'))->assertOk()->assertSee('Synthetic dose')->assertDontSee('Synthetic treatment');
        $this->get(route('patient.section','treatments'))->assertOk()->assertSee('Synthetic treatment')->assertDontSee('Synthetic dose');
        $url = route('patient.consultation.print',$record->id);
        $this->get($url)->assertOk()->assertSee('Synthetic medicine')->assertSee('Synthetic diagnosis');
        $profile->forceFill(['portal_user_id'=>null])->save();
        $this->get($url)->assertNotFound();
        $this->get(route('patient.section','treatments'))->assertDontSee('Synthetic treatment');
    }
}
