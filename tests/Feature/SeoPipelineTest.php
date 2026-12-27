<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeoPipelineTest extends TestCase
{
    use RefreshDatabase;

    public function test_competitor_signal_can_be_recorded_listed_and_reviewed(): void
    {
        $organization = Organization::create(['name' => 'SEO Test Org', 'slug' => 'seo-test-org']);
        $role = Role::create([
            'organization_id' => $organization->id,
            'name' => 'SEO Executive',
            'key' => 'seo-executive',
        ]);
        $permissions = collect(['seo.view', 'seo.manage'])->map(
            fn (string $key) => Permission::firstOrCreate(
                ['key' => $key],
                ['description' => 'Manage SEO work'],
            )->id,
        );
        $role->permissions()->attach($permissions);
        $user = User::factory()->create();
        $organization->users()->attach($user, ['role_id' => $role->id, 'is_active' => true]);

        $this->actingAs($user)->post(route('seo.pipeline.signal', $organization->slug), [
            'competitor' => 'Synthetic competitor',
            'signal' => 'Synthetic UAT signal',
            'evidence' => 'Synthetic evidence only.',
            'action' => 'Manual review only',
        ])->assertRedirect()->assertSessionHas('status', 'Competitor signal recorded for review.');

        $signal = DB::table('seo_competitor_signals')
            ->where('organization_id', $organization->id)
            ->firstOrFail();

        $this->get(route('seo.pipeline.index', $organization->slug))
            ->assertOk()
            ->assertSee('Synthetic competitor')
            ->assertSee('Synthetic UAT signal')
            ->assertSee('Synthetic evidence only.');

        $this->put(route('seo.pipeline.review', [$organization->slug, $signal->id]), [
            'status' => 'reviewed',
            'action' => 'Manual review completed',
        ])->assertRedirect()->assertSessionHas('status', 'SEO signal status updated.');

        $this->assertDatabaseHas('seo_competitor_signals', [
            'id' => $signal->id,
            'organization_id' => $organization->id,
            'status' => 'reviewed',
            'action' => 'Manual review completed',
        ]);
        $this->assertDatabaseHas('security_audit_logs', [
            'organization_id' => $organization->id,
            'action' => 'seo.signal_recorded',
            'subject_id' => (string) $signal->id,
        ]);
        $this->assertDatabaseHas('security_audit_logs', [
            'organization_id' => $organization->id,
            'action' => 'seo.signal_reviewed',
            'subject_id' => (string) $signal->id,
        ]);
    }
}
