<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSubmenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_catalogue_is_permission_and_tenant_scoped(): void
    {
        $org = Organization::create(['name' => 'Products tenant', 'slug' => 'products-tenant']);
        $other = Organization::create(['name' => 'Other tenant', 'slug' => 'other-tenant']);
        $role = Role::create(['organization_id' => $org->id, 'name' => 'Product manager', 'key' => 'product-manager']);
        $role->permissions()->attach(Permission::where('key', 'products.view')->firstOrFail()->id);
        $user = User::factory()->create();
        $org->users()->attach($user, ['role_id' => $role->id, 'is_active' => true]);

        $this->actingAs($user)->get(route('organization.products.index', $org->slug))
            ->assertOk()->assertSee('Product catalogue');
        $this->actingAs($user)->get(route('organization.products.index', $other->slug))
            ->assertNotFound();
    }

    public function test_product_management_actions_require_manage_permission(): void
    {
        $org = Organization::create(['name' => 'Read only tenant', 'slug' => 'read-only-products']);
        $role = Role::create(['organization_id' => $org->id, 'name' => 'Viewer', 'key' => 'viewer']);
        $role->permissions()->attach(Permission::where('key', 'products.view')->firstOrFail()->id);
        $user = User::factory()->create();
        $org->users()->attach($user, ['role_id' => $role->id, 'is_active' => true]);

        $this->actingAs($user)->post(route('organization.products.purchase', $org->slug), [
            'supplier' => 'Supplier', 'product_id' => 1, 'quantity' => 1, 'unit_cost' => '10.00',
        ])->assertForbidden();
    }
}
