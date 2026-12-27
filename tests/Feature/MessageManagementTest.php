<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Organization;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class MessageManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_clinic_scoped_staff_can_queue_and_simulate_only_their_opted_in_recipients(): void
    {
        $organization = Organization::create(['name' => 'Synthetic Group', 'slug' => 'synthetic-group']);
        $clinic = $organization->clinics()->create([
            'name' => 'Clinic A',
            'slug' => 'clinic-a',
            'status' => 'active',
        ]);
        $otherClinic = $organization->clinics()->create([
            'name' => 'Clinic B',
            'slug' => 'clinic-b',
            'status' => 'active',
        ]);
        $role = Role::create(['organization_id' => $organization->id, 'name' => 'Front Desk', 'key' => 'front-desk']);
        $permissions = collect(['messages.view', 'messages.manage'])->map(
            fn (string $key) => Permission::firstOrCreate(['key' => $key], ['description' => 'Manage synthetic messages']),
        );
        $role->permissions()->attach($permissions->pluck('id')->all());
        $user = User::factory()->create();
        $organization->users()->attach($user, [
            'role_id' => $role->id,
            'clinic_id' => $clinic->id,
            'is_active' => true,
        ]);

        $clinicPatient = $this->patient($organization, $clinic, 'Clinic A Patient');
        $otherPatient = $this->patient($organization, $otherClinic, 'Clinic B Patient');
        $clinicPreference = $this->preference($organization, $clinicPatient, 'a@example.test');
        $otherPreference = $this->preference($organization, $otherPatient, 'b@example.test');
        $templateId = DB::table('message_templates')->insertGetId([
            'organization_id' => $organization->id,
            'key' => 'recall',
            'subject' => 'Synthetic recall',
            'body' => 'Synthetic message',
            'approved' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('messages.index', $organization->slug))
            ->assertOk()
            ->assertSee('a@example.test')
            ->assertDontSee('b@example.test');

        $this->post(route('messages.queue', [$organization->slug, $templateId]))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('message_outbox', [
            'organization_id' => $organization->id,
            'preference_id' => $clinicPreference,
            'template_id' => $templateId,
            'status' => 'queued',
        ]);
        $this->assertDatabaseMissing('message_outbox', ['preference_id' => $otherPreference]);

        $this->artisan('messages:simulate')->assertSuccessful();

        $this->assertDatabaseHas('message_outbox', [
            'preference_id' => $clinicPreference,
            'status' => 'simulated',
        ]);
        $this->assertDatabaseMissing('message_outbox', ['preference_id' => $otherPreference]);
    }

    private function patient(Organization $organization, Clinic $clinic, string $name): Patient
    {
        static $sequence = 0;
        $sequence++;

        return Patient::create([
            'organization_id' => $organization->id,
            'clinic_id' => $clinic->id,
            'patient_number' => sprintf('PT-MSG%04d', $sequence),
            'full_name' => $name,
            'phone' => '9999999999',
            'email' => strtolower(str_replace(' ', '.', $name)).'@example.test',
            'status' => 'active',
        ]);
    }

    private function preference(Organization $organization, Patient $patient, string $destination): int
    {
        return DB::table('message_preferences')->insertGetId([
            'organization_id' => $organization->id,
            'patient_id' => $patient->id,
            'name' => $patient->full_name,
            'destination' => $destination,
            'channel' => 'email',
            'unsubscribe_token' => Str::uuid()->toString(),
            'consented_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
