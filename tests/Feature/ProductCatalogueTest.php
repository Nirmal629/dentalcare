<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_catalogue_exposes_only_available_products_for_mapped_tenant(): void
    {
        $first = Organization::create(['name' => 'First', 'slug' => 'first', 'settings' => ['website_domains' => ['first.test']]]);
        $second = Organization::create(['name' => 'Second', 'slug' => 'second', 'settings' => ['website_domains' => ['second.test']]]);
        Product::create(['organization_id' => $first->id, 'sku' => 'ONE', 'name' => 'Visible Brush', 'price_paise' => 1005, 'is_available' => true]);
        Product::create(['organization_id' => $first->id, 'sku' => 'HIDDEN', 'name' => 'Hidden Brush', 'price_paise' => 2000, 'is_available' => false]);
        Product::create(['organization_id' => $second->id, 'sku' => 'OTHER', 'name' => 'Other Brush', 'price_paise' => 3000, 'is_available' => true]);
        $this->get('http://first.test/our-products/')->assertOk()->assertSee('Visible Brush')->assertSee('10.05')
            ->assertDontSee('Hidden Brush')->assertDontSee('Other Brush');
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
    }
}
