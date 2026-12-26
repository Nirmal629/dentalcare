<?php
namespace Tests\Feature;

use App\Models\{AppointmentRequest,Organization,User};
use App\Services\VisitRevenueSplit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceSummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sets_rate_for_future_receipts_and_patient_is_denied(): void
    {
        $this->seed();
        $admin = User::whereEmail('superadmin@demo.test')->firstOrFail();
        $org = $admin->activeOrganizations()->firstOrFail();
        $org->users()->updateExistingPivot($admin->id,['clinic_id'=>null]);
        $doctor = User::whereEmail('doctor@demo.test')->firstOrFail();
        $url = route('finance.rates',$org->slug);
        $rates = ['doctor'=>$doctor->id,'provider_rate'=>2500,'product_tax'=>500];
        $this->actingAs($admin)->get(route('superadmin.dashboard'))->assertOk()->assertSee(route('finance.summary',$org->slug));
        $this->put($url,$rates)->assertRedirect()->assertSessionHasNoErrors();
        $this->get(route('finance.summary',$org->slug))->assertOk()->assertSee('Recorded closings');
        $visit = new AppointmentRequest(['organization_id'=>$org->id,'doctor_user_id'=>$doctor->id]);
        $this->assertSame(26,VisitRevenueSplit::snapshot($visit,102)['provider_share_paise']);
        $this->assertEquals(500,data_get($org->fresh()->settings,'billing.product_tax_rate_bps'));
        session()->flush();
        $this->actingAs(User::whereEmail('patient@demo.test')->firstOrFail())->put($url,$rates)->assertForbidden();
    }
}
