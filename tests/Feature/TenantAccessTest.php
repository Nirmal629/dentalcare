<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_membership_and_clinic_relationships_are_organization_scoped(): void
    {
        $first = Organization::create(['name' => 'Synthetic One', 'slug' => 'synthetic-one']);
        $second = Organization::create(['name' => 'Synthetic Two', 'slug' => 'synthetic-two']);
        $firstClinic = $first->clinics()->create(['name' => 'Clinic One', 'slug' => 'clinic-one']);
        $secondClinic = $second->clinics()->create(['name' => 'Clinic Two', 'slug' => 'clinic-two']);
        $role = Role::create(['organization_id' => $first->id, 'name' => 'Front Desk', 'key' => 'front-desk']);
        $permission = Permission::create(['key' => 'appointments.view', 'description' => 'View appointments']);
        $role->permissions()->attach($permission);
        $user = User::factory()->create();
        $first->users()->attach($user, ['role_id' => $role->id, 'clinic_id' => $firstClinic->id, 'is_active' => true]);

        $this->assertTrue($user->hasPermissionInOrganization('appointments.view', $first->id));
        $this->assertFalse($user->hasPermissionInOrganization('appointments.view', $second->id));
        $this->assertSame($first->id, $firstClinic->organization_id);
        $this->assertSame($second->id, $secondClinic->organization_id);
        $this->assertDatabaseMissing('organization_user', [
            'organization_id' => $first->id,
            'user_id' => $user->id,
            'clinic_id' => $secondClinic->id,
        ]);
    }

    public function test_database_rejects_membership_linking_a_clinic_from_another_organization(): void
    {
        $first = Organization::create(['name' => 'Synthetic One', 'slug' => 'synthetic-one']);
        $second = Organization::create(['name' => 'Synthetic Two', 'slug' => 'synthetic-two']);
        $clinic = $second->clinics()->create(['name' => 'Clinic Two', 'slug' => 'clinic-two']);
        $role = Role::create(['organization_id' => $first->id, 'name' => 'Doctor', 'key' => 'doctor']);
        $user = User::factory()->create();

        $this->expectException(\Illuminate\Database\QueryException::class);
        $first->users()->attach($user, ['role_id' => $role->id, 'clinic_id' => $clinic->id, 'is_active' => true]);
    }
}
