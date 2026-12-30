<?php

namespace Tests\Feature;

use App\Models\AppointmentRequest;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ConsolidatedBillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_provider_share_boundaries_and_missing_rate(): void
    {
        $this->seed();
        $visit = AppointmentRequest::whereReference('DEMO-APPT-0001')->firstOrFail();
        $org = $visit->organization;
        $this->assertArrayNotHasKey('provider_share_paise', \App\Services\VisitRevenueSplit::snapshot($visit, 101));
        foreach ([0 => 0, 5000 => 51, 10000 => 101] as $rate => $share) {
            $org->settings = ['billing' => ['provider_rates' => [$visit->doctor_user_id => $rate]]];
            $this->assertSame($share, \App\Services\VisitRevenueSplit::snapshot($visit, 101)['provider_share_paise']);
        }
        $org->settings = ['billing' => ['provider_rates' => [$visit->doctor_user_id => 10001]]];
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        \App\Services\VisitRevenueSplit::snapshot($visit, 101);
    }

    public function test_discount_credit_and_export_reconcile()
    {
        $this->seed();
        $admin = User::whereEmail('superadmin@demo.test')->firstOrFail();
        $org = $admin->activeOrganizations()->firstOrFail();
        $visit = AppointmentRequest::whereReference('DEMO-APPT-0001')->firstOrFail();
        $visit->update(['status' => 'completed']);
        $product = Product::whereSku('DEMO-BRUSH')->firstOrFail();
        $product->update(['stock_quantity' => 5, 'price_paise' => 10000]);
        $this->actingAs($admin)->put(route('loyalty.update', $org->slug), ['points_per_100_paise' => 1, 'redemption_paise_per_point' => 100, 'cap_bps' => 2000, 'product' => 1, 'treatment' => 1])->assertSessionHasNoErrors();
        $this->put(route('finance.rates', $org->slug), ['product_tax' => 500, 'doctor' => $visit->doctor_user_id, 'provider_rate' => 2500])->assertSessionHasNoErrors();
        DB::table('loyalty_accounts')->insert(['organization_id' => $org->id, 'clinic_id' => $visit->clinic_id, 'patient_id' => $visit->patient_id, 'points' => 30]);
        $sale = ['visit_id' => $visit->id, 'product_id' => $product->id, 'quantity' => 1, 'request_key' => (string) Str::uuid(), 'received' => 1, 'discount_points' => 10, 'cash_inr' => '94.50'];
        $url = route('product-invoices.store', $org->slug);
        $this->post($url, ['discount_points' => 21] + $sale)->assertSessionHasErrors('discount_points');
        $this->post($url, ['cash_inr' => '90.00'] + $sale)->assertSessionHasErrors('cash_inr');
        $this->assertEquals(30, DB::table('loyalty_accounts')->value('points'));
        $this->post($url, $sale)->assertRedirect();
        $invoice = DB::table('product_invoices')->firstOrFail();
        $this->post($url, $sale)->assertRedirect();
        $this->assertEquals(20, DB::table('loyalty_accounts')->value('points'));
        $this->post(route('product-invoices.refund', [$org->slug, $invoice->reference]), ['reason' => 'Return'])->assertRedirect();
        $this->assertEquals(30, DB::table('loyalty_accounts')->value('points'));
        $this->post(route('payments.store', [$org->slug, $visit->id]), ['amount' => '100', 'discount_points' => 10, 'cash_inr' => '90.00', 'received' => 1])->assertRedirect();
        $this->assertDatabaseHas('visit_payments', ['amount_paise' => 9000, 'provider_share_paise' => 2250]);
        $today = now('Asia/Kolkata')->toDateString();
        $export = route('finance.export', [$org->slug, 'from' => $today, 'to' => $today]);
        $this->get($export)->assertOk()->assertSee('credit')->assertSee('100.00,10.00,90.00,0.00,90.00,22.50,67.50');
        session()->flush();
        $this->actingAs(User::whereEmail('frontdesk@demo.test')->firstOrFail())->get($export)->assertForbidden();
    }
}
