<?php
namespace Tests\Feature;

use App\Models\{Patient,PatientOrder,Product,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientCartTest extends TestCase
{
    use RefreshDatabase;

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
                'request_key' => (string) \Illuminate\Support\Str::uuid(),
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
        $user=User::whereEmail('patient@demo.test')->firstOrFail();
        $profile=Patient::wherePortalUserId($user->id)->firstOrFail();
        $product=Product::whereOrganizationId($profile->organization_id)->firstOrFail();
        $stock=$product->stock_quantity;
        $this->actingAs($user)->post(route('patient.cart'),['product_id'=>$product->id,'quantity'=>2])->assertRedirect();
        $key=$this->get(route('patient.cart'))->assertOk()->assertSee('Review order')->viewData('key');
        $form=['clinic_id'=>$profile->clinic_id,'request_key'=>$key];
        $this->post(route('patient.orders.store'),$form)->assertRedirect();
        $this->post(route('patient.orders.store'),$form)->assertRedirect();
        $order=PatientOrder::sole();
        $this->assertEquals($stock-2,$product->fresh()->stock_quantity);
        $this->get(route('patient.orders.show',$order->reference))->assertOk()->assertSee($product->name);
        $this->post(route('patient.orders.change',[$order->reference,'pay']))->assertRedirect();
        $this->assertNotNull($order->fresh()->invoice_number);
        $this->post(route('patient.orders.change',[$order->reference,'refund']))->assertRedirect();
        $this->assertNotNull($order->fresh()->credit_number);
        $this->assertEquals($stock,$product->fresh()->stock_quantity);
        $this->post(route('patient.orders.change',[$order->reference,'refund']))->assertStatus(409);
    }
}
