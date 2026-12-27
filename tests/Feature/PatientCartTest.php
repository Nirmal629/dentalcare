<?php

namespace Tests\Feature;

use App\Models\IntegrationConfiguration;
use App\Models\IntegrationExecution;
use App\Models\Patient;
use App\Models\PatientOrder;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PatientCartTest extends TestCase
{
    use RefreshDatabase;

    public function test_unlinked_patient_gets_guidance_without_access_to_cart_or_checkout(): void
    {
        $this->seed();
        $user = User::whereEmail('patient@demo.test')->firstOrFail();
        Patient::wherePortalUserId($user->id)->update(['portal_user_id' => null]);
        $this->actingAs($user)->get(route('patient.cart'))->assertOk()
            ->assertSee('Your patient profile needs to be linked')
            ->assertSee(route('patient.home'), false);
        $this->get(route('patient.orders.index'))->assertOk()->assertSee('Your patient profile needs to be linked');
        $this->post(route('patient.cart'), ['product_id' => 1, 'quantity' => 1])->assertForbidden();
        $this->post(route('patient.orders.store'), [])->assertForbidden();
        $this->assertDatabaseCount('patient_orders', 0);
    }

    public function test_cancel_and_expiry_each_restore_the_reservation_once(): void
    {
        $this->seed();
        $user = User::whereEmail('patient@demo.test')->firstOrFail();
        $patient = Patient::wherePortalUserId($user->id)->firstOrFail();
        $product = Product::whereOrganizationId($patient->organization_id)->firstOrFail();
        $stock = $product->stock_quantity;
        $this->actingAs($user);
        foreach (['cancelled', 'expired'] as $status) {
            $this->post(route('patient.orders.store'), [
                'product_id' => $product->id, 'quantity' => 2, 'clinic_id' => $patient->clinic_id,
                'request_key' => (string) Str::uuid(),
            ])->assertRedirect();
            $order = PatientOrder::latest('id')->firstOrFail();
            if ($status === 'expired') {
                $this->travel(31)->minutes();
                $this->artisan('orders:release-expired')->assertSuccessful();
                $this->artisan('orders:release-expired')->assertSuccessful();
            } else {
                $this->post(route('patient.orders.change', [$order->reference, 'cancel']))->assertRedirect();
            }
            $this->assertSame($status, $order->fresh()->status);
            $this->post(route('patient.orders.change', [$order->reference, 'cancel']))->assertStatus(409);
            $this->assertEquals($stock, $product->fresh()->stock_quantity);
        }
    }

    public function test_review_reserve_pay_and_reverse_order(): void
    {
        $this->seed();
        $user = User::whereEmail('patient@demo.test')->firstOrFail();
        $profile = Patient::wherePortalUserId($user->id)->firstOrFail();
        $product = Product::whereOrganizationId($profile->organization_id)->firstOrFail();
        $stock = $product->stock_quantity;
        $this->actingAs($user)->post(route('patient.cart'), ['product_id' => $product->id, 'quantity' => 2])->assertRedirect();
        $key = $this->get(route('patient.cart'))->assertOk()->assertSee('Review order')->viewData('key');
        $form = ['clinic_id' => $profile->clinic_id, 'request_key' => $key];
        $this->post(route('patient.orders.store'), $form)->assertRedirect();
        $this->post(route('patient.orders.store'), $form)->assertRedirect();
        $order = PatientOrder::sole();
        $this->assertEquals($stock - 2, $product->fresh()->stock_quantity);
        $this->get(route('patient.orders.show', $order->reference))->assertOk()->assertSee($product->name);
        $this->post(route('patient.orders.change', [$order->reference, 'pay']))->assertRedirect();
        $order->refresh();
        $this->assertSame('simulated_paid', $order->status);
        $this->assertSame('simulated', $order->payment_status);
        $this->assertNull($order->paid_at);
        $this->assertNotNull($order->invoice_number);
        $this->assertDatabaseHas('integration_executions', [
            'organization_id' => $profile->organization_id,
            'integration_key' => 'ecommerce',
            'operation' => 'product_order_created',
            'status' => 'simulated',
            'is_simulated' => true,
        ]);
        $this->assertDatabaseHas('integration_executions', [
            'organization_id' => $profile->organization_id,
            'integration_key' => 'razorpay',
            'operation' => 'product_order_payment',
            'status' => 'simulated',
            'is_simulated' => true,
        ]);
        $paymentExecution = IntegrationExecution::where('integration_key', 'razorpay')
            ->where('operation', 'product_order_payment')
            ->sole();
        $this->assertFalse($paymentExecution->response_metadata['external_request_made']);
        $this->assertDatabaseCount('visit_payments', 0);
        $this->post(route('patient.orders.change', [$order->reference, 'refund']))->assertRedirect();
        $order->refresh();
        $this->assertSame('simulated_refunded', $order->status);
        $this->assertSame('simulated_refunded', $order->payment_status);
        $this->assertNull($order->refunded_at);
        $this->assertNotNull($order->credit_number);
        $this->assertEquals($stock, $product->fresh()->stock_quantity);
        $this->post(route('patient.orders.change', [$order->reference, 'refund']))->assertStatus(409);
    }

    public function test_payment_simulation_requires_central_razorpay_simulation_mode(): void
    {
        $this->seed();
        $user = User::whereEmail('patient@demo.test')->firstOrFail();
        $patient = Patient::wherePortalUserId($user->id)->firstOrFail();
        $product = Product::whereOrganizationId($patient->organization_id)->firstOrFail();
        IntegrationConfiguration::create([
            'organization_id' => $patient->organization_id,
            'scope_key' => 'organization',
            'integration_key' => 'razorpay',
            'mode' => 'disabled',
            'enabled' => false,
            'settings' => ['credentials' => []],
        ]);

        $this->actingAs($user)->post(route('patient.orders.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
            'clinic_id' => $patient->clinic_id,
            'request_key' => (string) Str::uuid(),
        ])->assertRedirect();
        $order = PatientOrder::sole();

        $this->get(route('patient.orders.show', $order->reference))
            ->assertOk()
            ->assertDontSee('Simulate payment');
        $this->post(route('patient.orders.change', [$order->reference, 'pay']))->assertForbidden();
        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->assertDatabaseMissing('integration_executions', [
            'organization_id' => $patient->organization_id,
            'integration_key' => 'razorpay',
            'operation' => 'product_order_payment',
        ]);
    }

    public function test_local_order_remains_available_when_external_commerce_sync_is_disabled(): void
    {
        $this->seed();
        $user = User::whereEmail('patient@demo.test')->firstOrFail();
        $patient = Patient::wherePortalUserId($user->id)->firstOrFail();
        $product = Product::whereOrganizationId($patient->organization_id)->firstOrFail();
        IntegrationConfiguration::create([
            'organization_id' => $patient->organization_id,
            'scope_key' => 'organization',
            'integration_key' => 'ecommerce',
            'mode' => 'disabled',
            'enabled' => false,
            'settings' => ['credentials' => []],
        ]);

        $this->actingAs($user)->post(route('patient.orders.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
            'clinic_id' => $patient->clinic_id,
            'request_key' => (string) Str::uuid(),
        ])->assertRedirect();

        $this->assertSame('pending', PatientOrder::sole()->status);
        $this->assertDatabaseMissing('integration_executions', [
            'organization_id' => $patient->organization_id,
            'integration_key' => 'ecommerce',
        ]);
    }

    public function test_retry_simulation_fails_once_then_completes_without_settlement(): void
    {
        $this->seed();
        $user = User::whereEmail('patient@demo.test')->firstOrFail();
        $patient = Patient::wherePortalUserId($user->id)->firstOrFail();
        $product = Product::whereOrganizationId($patient->organization_id)->firstOrFail();
        IntegrationConfiguration::create([
            'organization_id' => $patient->organization_id,
            'scope_key' => 'organization',
            'integration_key' => 'razorpay',
            'mode' => 'simulation',
            'enabled' => true,
            'settings' => ['credentials' => [], 'simulation_scenario' => 'retry'],
        ]);

        $this->actingAs($user)->post(route('patient.orders.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
            'clinic_id' => $patient->clinic_id,
            'request_key' => (string) Str::uuid(),
        ])->assertRedirect();
        $order = PatientOrder::sole();

        $this->post(route('patient.orders.change', [$order->reference, 'pay']))->assertRedirect();
        $this->assertSame('retryable_failure', $order->fresh()->payment_status);
        $this->assertSame(1, $order->fresh()->payment_attempts);
        $this->assertSame('failed', IntegrationExecution::where('integration_key', 'razorpay')->sole()->status);

        $this->post(route('patient.orders.change', [$order->reference, 'pay']))->assertRedirect();
        $this->assertSame('simulated_paid', $order->fresh()->status);
        $this->assertSame(2, $order->fresh()->payment_attempts);
        $this->assertNull($order->fresh()->paid_at);
        $this->assertSame(2, IntegrationExecution::where('integration_key', 'razorpay')->count());

        $stockAfterReservation = $product->fresh()->stock_quantity;
        $this->post(route('patient.orders.change', [$order->reference, 'refund']))->assertRedirect();
        $this->assertSame('refund_retryable', $order->fresh()->payment_status);
        $this->assertSame($stockAfterReservation, $product->fresh()->stock_quantity);
        $this->post(route('patient.orders.change', [$order->reference, 'refund']))->assertRedirect();
        $this->assertSame('simulated_refunded', $order->fresh()->status);
        $this->assertSame($stockAfterReservation + 1, $product->fresh()->stock_quantity);
        $this->assertSame(2, $order->fresh()->refund_attempts);
        $this->post(route('patient.orders.change', [$order->reference, 'refund']))->assertStatus(409);
        $this->assertSame($stockAfterReservation + 1, $product->fresh()->stock_quantity);
    }
}
