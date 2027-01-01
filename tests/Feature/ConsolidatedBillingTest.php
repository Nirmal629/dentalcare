<?php

namespace Tests\Feature;

use App\Models\AppointmentRequest;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\VisitRevenueSplit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ConsolidatedBillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_loyalty_page_renders_for_organization_and_clinic_scoped_members(): void
    {
        $this->seed();
        $organization = Organization::where('slug', 'demo-endocare')->firstOrFail();
        $admin = User::where('email', 'superadmin@demo.test')->firstOrFail();

        $this->actingAs($admin)->get(route('loyalty.index', $organization->slug))
            ->assertOk()->assertSee('Programme settings')->assertSee('Patient balances');

        $role = Role::create([
            'organization_id' => $organization->id,
            'name' => 'Loyalty Reader',
            'key' => 'loyalty-reader',
        ]);
        $role->permissions()->attach(Permission::where('key', 'loyalty.view')->firstOrFail());
        $clinic = $organization->clinics()->where('slug', 'central-clinic')->firstOrFail();
        $reader = User::factory()->create();
        $organization->users()->attach($reader, [
            'role_id' => $role->id,
            'clinic_id' => $clinic->id,
            'is_active' => true,
        ]);

        $this->flushSession();
        $this->actingAs($reader)->get(route('loyalty.index', $organization->slug))
            ->assertOk()->assertSee('Patient balances')->assertDontSee('Programme settings');
    }

    public function test_loyalty_history_search_and_totals_respect_clinic_scope(): void
    {
        $this->seed();
        $organization = Organization::where('slug', 'demo-endocare')->firstOrFail();
        $clinic = $organization->clinics()->where('slug', 'central-clinic')->firstOrFail();
        $otherClinic = $organization->clinics()->create(['name' => 'Second synthetic clinic', 'slug' => 'second-synthetic']);
        $visible = DB::table('patients')->where('organization_id', $organization->id)->where('clinic_id', $clinic->id)->firstOrFail();
        $hiddenId = DB::table('patients')->insertGetId([
            'organization_id' => $organization->id, 'clinic_id' => $otherClinic->id,
            'patient_number' => 'PT-HIDDEN', 'full_name' => 'Hidden Synthetic Patient',
            'phone' => '0000000000', 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach ([[$visible->id, $clinic->id, 25], [$hiddenId, $otherClinic->id, 75]] as [$patientId, $clinicId, $points]) {
            DB::table('loyalty_accounts')->insert(['organization_id' => $organization->id, 'clinic_id' => $clinicId, 'patient_id' => $patientId, 'points' => $points, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('loyalty_transactions')->insert(['organization_id' => $organization->id, 'patient_id' => $patientId, 'source_id' => $patientId, 'source_type' => 'test_credit', 'points' => $points, 'reason' => 'Synthetic credit '.$patientId, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('loyalty_redemptions')->insert(['organization_id' => $organization->id, 'clinic_id' => $clinicId, 'patient_id' => $patientId, 'redeemed_by' => User::where('email', 'superadmin@demo.test')->value('id'), 'points' => 5, 'value_paise' => 500, 'reason' => 'Synthetic redemption '.$patientId, 'created_at' => now(), 'updated_at' => now()]);
        }
        $admin = User::where('email', 'superadmin@demo.test')->firstOrFail();
        $this->actingAs($admin)->get(route('loyalty.index', $organization->slug))->assertOk()->assertSee('100')->assertSee('PT-HIDDEN');
        $this->get(route('loyalty.index', [$organization->slug, 'tab' => 'activity']))->assertOk()->assertSee('Point activity')->assertSee('PT-HIDDEN');
        $this->get(route('loyalty.index', [$organization->slug, 'tab' => 'redemptions']))->assertOk()->assertSee('INR 5.00')->assertSee('PT-HIDDEN');
        $this->get(route('loyalty.index', [$organization->slug, 'search' => $visible->patient_number]))->assertOk()->assertSee($visible->patient_number)->assertDontSee('PT-HIDDEN');

        $role = Role::create(['organization_id' => $organization->id, 'name' => 'Scoped Loyalty Reader', 'key' => 'scoped-loyalty-reader']);
        $role->permissions()->attach(Permission::where('key', 'loyalty.view')->firstOrFail());
        $reader = User::factory()->create();
        $organization->users()->attach($reader, ['role_id' => $role->id, 'clinic_id' => $clinic->id, 'is_active' => true]);
        $this->flushSession();
        $this->actingAs($reader)->get(route('loyalty.index', $organization->slug))->assertOk()->assertSee($visible->patient_number)->assertDontSee('PT-HIDDEN')->assertDontSee('Programme settings');
        $this->get(route('loyalty.index', [$organization->slug, 'tab' => 'activity']))->assertOk()->assertSee($visible->patient_number)->assertDontSee('PT-HIDDEN');
        $this->get(route('loyalty.index', [$organization->slug, 'tab' => 'redemptions']))->assertOk()->assertSee($visible->patient_number)->assertDontSee('PT-HIDDEN');
        $this->get(route('loyalty.index', [$organization->slug, 'tab' => 'activity', 'search' => 'Hidden']))->assertOk()->assertDontSee('PT-HIDDEN');
        $this->put(route('loyalty.update', $organization->slug), ['points_per_100_paise' => 2, 'redemption_paise_per_point' => 100, 'cap_bps' => 500])->assertForbidden();
    }

    public function test_provider_share_boundaries_and_missing_rate(): void
    {
        $this->seed();
        $visit = AppointmentRequest::whereReference('DEMO-APPT-0001')->firstOrFail();
        $org = $visit->organization;
        $this->assertArrayNotHasKey('provider_share_paise', VisitRevenueSplit::snapshot($visit, 101));
        foreach ([0 => 0, 5000 => 51, 10000 => 101] as $rate => $share) {
            $org->settings = ['billing' => ['provider_rates' => [$visit->doctor_user_id => $rate]]];
            $this->assertSame($share, VisitRevenueSplit::snapshot($visit, 101)['provider_share_paise']);
        }
        $org->settings = ['billing' => ['provider_rates' => [$visit->doctor_user_id => 10001]]];
        $this->expectException(HttpException::class);
        VisitRevenueSplit::snapshot($visit, 101);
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
