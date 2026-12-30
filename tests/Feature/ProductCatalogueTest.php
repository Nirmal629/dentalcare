<?php

namespace Tests\Feature;

use App\Models\AppointmentRequest;
use App\Models\Organization;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductCatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_closed_payment_day_rejects_new_cash_postings_but_allows_idempotent_replays(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-01-02 19:00:00', 'UTC'));
        $this->seed();
        $org = Organization::where('slug', 'demo-endocare')->firstOrFail();
        $org->update(['settings' => []]);
        $desk = User::where('email', 'frontdesk@demo.test')->firstOrFail();
        $visit = AppointmentRequest::where('reference', 'DEMO-APPT-0001')->firstOrFail();
        $visit->update(['status' => 'completed']);
        $otherVisit = $visit->replicate();
        $otherVisit->reference = 'DEMO-APPT-0002';
        $otherVisit->save();
        $product = Product::where('sku', 'DEMO-BRUSH')->firstOrFail();
        $product->update(['stock_quantity' => 10]);
        $paymentUrl = route('payments.store', [$org->slug, $visit->id]);
        $payment = ['amount' => '250.00', 'received' => '1'];
        $saleUrl = route('product-invoices.store', $org->slug);
        $sale = ['visit_id' => $visit->id, 'product_id' => $product->id, 'quantity' => 1,
            'received' => 1, 'request_key' => (string) Str::uuid()];

        $this->actingAs($desk)->post($paymentUrl, $payment)->assertRedirect();
        $this->post($saleUrl, $sale)->assertRedirect();
        $invoice = DB::table('product_invoices')->first();
        $receipt = DB::table('visit_payments')->first();
        $this->post(route('payments.day-close', $org->slug), [
            'clinic_id' => $visit->clinic_id, 'closing_date' => '2026-01-04',
        ])->assertSessionHasErrors('closing_date');
        $this->assertDatabaseCount('payment_day_closings', 0);
        $this->post(route('payments.day-close', $org->slug), [
            'clinic_id' => $visit->clinic_id, 'closing_date' => '2026-01-03',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'payment.day_closed', 'actor_user_id' => $desk->id]);
        $this->post(route('payments.day-close', $org->slug), [
            'clinic_id' => $visit->clinic_id, 'closing_date' => '2026-01-03',
        ])->assertSessionHasErrors('closing_date');

        $this->post($paymentUrl, $payment)->assertRedirect(route('payments.receipt', [$org->slug, $receipt->receipt]));
        $this->post($saleUrl, $sale)->assertRedirect(route('product-invoices.show', [$org->slug, $invoice->reference]));
        $this->post(route('payments.store', [$org->slug, $otherVisit->id]), $payment)->assertSessionHasErrors('payment_day');
        $this->post($saleUrl, array_replace($sale, ['request_key' => (string) Str::uuid()]))->assertSessionHasErrors('payment_day');
        $invoiceUrl = route('product-invoices.show', [$org->slug, $invoice->reference]);
        $this->from($invoiceUrl)->post(route('product-invoices.refund', [$org->slug, $invoice->reference]), ['reason' => 'Synthetic return'])
            ->assertRedirect($invoiceUrl)->assertSessionHasErrors('payment_day');
        $this->get($invoiceUrl)->assertOk()->assertSeeText('This payment day is closed. Record the transaction on an open day.');
        $this->postJson(route('payments.store', [$org->slug, $otherVisit->id]), $payment)
            ->assertUnprocessable()->assertJsonValidationErrors('payment_day');
        $this->assertDatabaseCount('visit_payments', 1);
        $this->assertDatabaseCount('product_invoices', 1);
        $this->assertDatabaseHas('product_invoices', ['id' => $invoice->id, 'status' => 'paid', 'refunded_at' => null]);
        $this->assertDatabaseCount('product_stock_movements', 1);
        $this->assertSame(9, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('payment_day_closings', ['clinic_id' => $visit->clinic_id, 'combined_paise' => 37500]);

        $this->travelTo(CarbonImmutable::parse('2026-01-03 19:00:00', 'UTC'));
        $this->post(route('product-invoices.refund', [$org->slug, $invoice->reference]), ['reason' => 'Synthetic return'])->assertRedirect();
        $this->post(route('payments.store', [$org->slug, $otherVisit->id]), $payment)->assertRedirect();
        $this->assertSame(10, $product->fresh()->stock_quantity);
        $this->post($saleUrl, array_replace($sale, ['request_key' => (string) Str::uuid()]))->assertRedirect();
        $this->assertSame(9, $product->fresh()->stock_quantity);
    }

    public function test_refund_only_payment_day_can_close_with_a_negative_net(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-01-02 19:00:00', 'UTC'));
        $this->seed();
        $org = Organization::where('slug', 'demo-endocare')->firstOrFail();
        $desk = User::where('email', 'frontdesk@demo.test')->firstOrFail();
        $visit = AppointmentRequest::where('reference', 'DEMO-APPT-0001')->firstOrFail();
        $visit->update(['status' => 'completed']);
        $product = Product::where('sku', 'DEMO-BRUSH')->firstOrFail();
        $product->update(['stock_quantity' => 5]);
        $sale = [
            'visit_id' => $visit->id, 'product_id' => $product->id, 'quantity' => 1, 'received' => 1,
            'request_key' => (string) Str::uuid(),
        ];
        $this->actingAs($desk)->post(route('product-invoices.store', $org->slug), $sale)->assertRedirect();
        $invoice = DB::table('product_invoices')->firstOrFail();

        $this->travelTo(CarbonImmutable::parse('2026-01-03 19:00:00', 'UTC'));
        $this->post(route('product-invoices.refund', [$org->slug, $invoice->reference]), ['reason' => 'Synthetic return'])->assertRedirect();
        $this->post(route('payments.day-close', $org->slug), [
            'clinic_id' => $visit->clinic_id, 'closing_date' => '2026-01-04',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('payment_day_closings', [
            'clinic_id' => $visit->clinic_id, 'closing_date' => '2026-01-04',
            'product_paise' => 0, 'refund_paise' => $invoice->total_paise,
            'combined_paise' => -$invoice->total_paise,
        ]);
        $this->get(route('payments.index', $org->slug))->assertOk()->assertSee('-125.00');
        $this->expectException(\RuntimeException::class);
        $migration = require base_path('database/migrations/2026_12_29_000002_allow_negative_payment_day_net.php');
        $migration->down();
    }

    public function test_stock_adjustment_is_authorized_scoped_and_audited(): void
    {
        $org = Organization::create(['name' => 'Stock org', 'slug' => 'stock-org']);
        $other = Organization::create(['name' => 'Other org', 'slug' => 'other-org']);
        $role = Role::create(['organization_id' => $org->id, 'name' => 'Manager', 'key' => 'manager']);
        $role->permissions()->attach(Permission::whereIn('key', ['products.view', 'products.manage', 'payments.view', 'payments.collect'])->pluck('id'));
        $user = User::factory()->create();
        $org->users()->attach($user, ['role_id' => $role->id, 'is_active' => true]);
        $product = Product::create(['organization_id' => $org->id, 'sku' => 'STOCK', 'name' => 'Stock item', 'price_paise' => 100, 'stock_quantity' => 5, 'is_available' => true]);
        $url = route('organization.products.stock', [$org->slug, $product->id]);
        $this->actingAs($user)->post($url, ['quantity_delta' => 3, 'reason' => 'delivery'])->assertRedirect();
        $this->assertSame(8, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('product_stock_movements', ['product_id' => $product->id, 'quantity_delta' => 3, 'reason' => 'delivery']);
        $this->actingAs($user)->post($url, ['quantity_delta' => -9, 'reason' => 'correction'])->assertStatus(422);
        $this->assertSame(8, $product->fresh()->stock_quantity);
        $this->get(route('organization.products.index', $other->slug))->assertNotFound();
        Product::create(['organization_id' => $org->id, 'sku' => 'LOW', 'name' => 'Low item', 'price_paise' => 100, 'stock_quantity' => 2, 'low_stock_threshold' => 5, 'is_available' => true]);
        Product::create(['organization_id' => $org->id, 'sku' => 'HEALTHY', 'name' => 'Healthy item', 'price_paise' => 100, 'stock_quantity' => 20, 'low_stock_threshold' => 5, 'is_available' => true]);
        $this->actingAs($user)->get(route('organization.products.index', [$org->slug, 'stock' => 'low']))->assertOk()->assertSee('Low item')->assertDontSee('Healthy item');
    }

    public function test_demo_seed_is_repeatable_and_separates_roles(): void
    {
        $this->seed();
        $this->seed();
        $org = Organization::where('slug', 'demo-endocare')->firstOrFail();
        $this->assertSame(7, $org->users()->count());
        $patient = User::where('email', 'patient@demo.test')->firstOrFail();
        $this->assertDatabaseHas('patients', ['organization_id' => $org->id, 'portal_user_id' => $patient->id]);
        $this->assertFalse($patient->hasPermissionInOrganization('products.view', $org->id));
        $desk = User::where('email', 'frontdesk@demo.test')->firstOrFail();
        $this->assertTrue($desk->hasPermissionInOrganization('products.view', $org->id));
        $this->assertFalse($desk->hasPermissionInOrganization('roles.manage', $org->id));
    }

    public function test_product_invoice_is_separate_and_scoped_to_visit_and_clinic(): void
    {
        $this->travelTo(Carbon::parse('2026-12-28 19:00:00', 'UTC'));
        $org = Organization::create(['name' => 'First', 'slug' => 'first']);
        $other = Organization::create(['name' => 'Other', 'slug' => 'other']);
        $clinic = $org->clinics()->create(['name' => 'Clinic', 'slug' => 'clinic']);
        $otherClinic = $org->clinics()->create(['name' => 'Other clinic', 'slug' => 'other-clinic']);
        $patient = Patient::create(['organization_id' => $org->id, 'clinic_id' => $clinic->id,
            'patient_number' => 'PT-TEST', 'full_name' => 'Synthetic Patient', 'phone' => '1234567890']);
        $visit = AppointmentRequest::create(['organization_id' => $org->id, 'clinic_id' => $clinic->id,
            'patient_id' => $patient->id, 'reference' => 'AR-PRODUCT-01', 'patient_name' => 'Synthetic Patient',
            'patient_phone' => '1234567890', 'preferred_date' => today(), 'preferred_time' => '10:00',
            'contact_consent_at' => now(), 'status' => 'completed']);
        $product = Product::create(['organization_id' => $org->id, 'sku' => 'BRUSH', 'name' => 'Brush',
            'price_paise' => 12505, 'is_available' => true]);
        $role = Role::create(['organization_id' => $org->id, 'name' => 'Front Desk', 'key' => 'front-desk']);
        $role->permissions()->attach(Permission::whereIn('key', ['payments.view', 'payments.collect'])->pluck('id'));
        $staff = User::factory()->create();
        $org->users()->attach($staff, ['role_id' => $role->id, 'clinic_id' => $clinic->id, 'is_active' => true]);
        $url = route('product-invoices.store', $org->slug);
        $payload = ['visit_id' => $visit->id, 'product_id' => $product->id, 'quantity' => 2,
            'received' => 1, 'request_key' => (string) Str::uuid()];
        $this->actingAs($staff)->post($url, $payload)->assertRedirect();
        $invoice = DB::table('product_invoices')->first();
        $this->post($url, $payload)->assertRedirect(route('product-invoices.show', [$org->slug, $invoice->reference]));
        $this->assertDatabaseCount('product_invoices', 1);
        $this->post($url, array_merge($payload, ['quantity' => 3]))->assertConflict();
        $this->assertSame(25010, $invoice->total_paise);
        $this->assertDatabaseCount('visit_payments', 0);
        $this->get(route('payments.index', $org->slug))->assertOk()->assertSee('250.10');
        $role->permissions()->attach(Permission::where('key', 'payments.export')->firstOrFail()->id);
        $export = route('payments.export', [$org->slug,
            'from' => '2026-12-29', 'to' => '2026-12-29']);
        $csv = $this->get($export)->assertOk()->streamedContent();
        $this->assertStringContainsString('product,'.$invoice->reference, $csv);
        $this->assertStringContainsString('250.10', $csv);
        $this->assertStringContainsString('2026-12-29 00:30:00', $csv);
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'product.invoice_paid']);
        $this->assertDatabaseHas('product_invoice_items', ['product_invoice_id' => $invoice->id, 'product_name' => 'Brush', 'quantity' => 2, 'unit_paise' => 12505, 'total_paise' => 25010]);
        $this->post(route('product-invoices.refund', [$org->slug, $invoice->reference]), ['reason' => 'Patient returned item'])->assertRedirect();
        $this->assertDatabaseHas('product_invoices', ['id' => $invoice->id, 'status' => 'refunded']);
        $this->assertSame(100, $product->fresh()->stock_quantity);
        $this->get(route('product-invoices.show', [$org->slug, $invoice->reference]))->assertOk()->assertSee('250.10');
        $product->update(['price_paise' => 30000]);
        $this->assertSame(12505, DB::table('product_invoices')->first()->unit_paise);
        $this->post($url, array_merge($payload, ['quantity' => 0]))->assertSessionHasErrors('quantity');
        $org->users()->updateExistingPivot($staff->id, ['clinic_id' => $otherClinic->id]);
        $this->get(route('product-invoices.show', [$org->slug, $invoice->reference]))->assertNotFound();
        $this->post($url, $payload)->assertNotFound();
        $this->get(route('product-invoices.index', $other->slug))->assertNotFound();
    }

    public function test_public_catalogue_exposes_only_available_products_for_mapped_tenant(): void
    {
        $first = Organization::create(['name' => 'First', 'slug' => 'first', 'settings' => ['website_domains' => ['first.test']]]);
        $second = Organization::create(['name' => 'Second', 'slug' => 'second', 'settings' => ['website_domains' => ['second.test']]]);
        Product::create(['organization_id' => $first->id, 'sku' => 'ONE', 'name' => 'Visible Brush', 'price_paise' => 1005, 'is_available' => true]);
        Product::create(['organization_id' => $first->id, 'sku' => 'HIDDEN', 'name' => 'Hidden Brush', 'price_paise' => 2000, 'is_available' => false]);
        Product::create(['organization_id' => $second->id, 'sku' => 'OTHER', 'name' => 'Other Brush', 'price_paise' => 3000, 'is_available' => true]);
        $this->get('http://first.test/our-products/')->assertOk()->assertSee('Visible Brush')->assertSee('10.05')
            ->assertSee(route('patient.login'), false)->assertDontSee('Hidden Brush')->assertDontSee('Other Brush');
        $this->get('http://unmapped.test/our-products/')->assertOk()->assertDontSee('Visible Brush')->assertDontSee('Other Brush');
    }

    public function test_catalogue_prices_permissions_and_tenant_scope(): void
    {
        $org = Organization::create(['name' => 'First', 'slug' => 'first']);
        $other = Organization::create(['name' => 'Second', 'slug' => 'second']);
        $role = Role::create(['organization_id' => $org->id, 'name' => 'Manager', 'key' => 'manager']);
        $user = User::factory()->create();
        $org->users()->attach($user, ['role_id' => $role->id, 'is_active' => true]);
        $index = route('organization.products.index', $org->slug);
        $this->actingAs($user)->get($index)->assertForbidden();
        $role->permissions()->attach(Permission::where('key', 'products.view')->firstOrFail()->id);
        $this->get($index)->assertOk();
        $this->post(route('organization.products.store', $org->slug), [
            'sku' => 'BRUSH-01', 'name' => 'Dental Brush', 'price' => '125.05', 'is_available' => 1,
        ])->assertForbidden();
        $role->permissions()->attach(Permission::where('key', 'products.manage')->firstOrFail()->id);
        $this->post(route('organization.products.store', $org->slug), [
            'sku' => 'BRUSH-01', 'name' => 'Dental Brush', 'price' => '125.05', 'is_available' => 1,
        ])->assertRedirect();
        $product = Product::firstOrFail();
        $this->assertSame(12505, $product->price_paise);
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'product.created']);
        $this->post(route('organization.products.store', $org->slug), [
            'sku' => 'BRUSH-01', 'name' => 'Duplicate', 'price' => '1.00', 'is_available' => 1,
        ])->assertSessionHasErrors('sku');
        $this->put(route('organization.products.update', [$other->slug, $product->id]), [
            'sku' => 'BRUSH-01', 'name' => 'Wrong tenant', 'price' => '1.00', 'is_available' => 1,
        ])->assertNotFound();
        $this->get(route('organization.products.index', $other->slug))->assertNotFound();
        $this->put(route('organization.products.update', [$org->slug, $product->id]), [
            'sku' => 'BRUSH-01', 'name' => 'Dental Brush', 'price' => '130.10', 'is_available' => 0,
        ])->assertRedirect();
        $this->assertSame(13010, $product->fresh()->price_paise);
        $this->assertFalse($product->fresh()->is_available);
        Product::create(['organization_id' => $other->id, 'sku' => 'BRUSH-02', 'name' => 'Foreign item', 'price_paise' => 100, 'is_available' => false]);
        for ($i = 0; $i < 21; $i++) {
            Product::create(['organization_id' => $org->id, 'sku' => "KIT-$i", 'name' => 'Care kit', 'price_paise' => 100, 'is_available' => true]);
        }
        $this->get($index.'?q=BRUSH&availability=0')->assertOk()->assertSee('Dental Brush')
            ->assertDontSee('Foreign item')->assertDontSee('Care kit')->assertViewHas('visible', 21)->assertViewHas('total', 22);
        $this->get($index.'?q=Care&availability=1&per_page=20&page=2')->assertOk()->assertSee('KIT-20')
            ->assertDontSee('KIT-19')->assertSee('q=Care')->assertSee('availability=1');
        $this->get($index.'?q[]=bad&per_page=500')->assertSessionHasErrors(['q', 'per_page']);
    }
}
