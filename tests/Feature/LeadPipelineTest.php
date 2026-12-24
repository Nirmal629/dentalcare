<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\LeadCallLog;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class LeadPipelineTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_page_resolves_only_the_website_tenant(): void
    {
        $first = $this->tenant('first-group', 'first.example.test');
        $second = $this->tenant('second-group', 'second.example.test');
        $firstClinic = $first->clinics()->create(['name' => 'First Clinic', 'slug' => 'first-clinic']);
        $secondClinic = $second->clinics()->create(['name' => 'Second Clinic', 'slug' => 'second-clinic']);

        $this->get('http://first.example.test/contact/')->assertOk()->assertSee('First Clinic')->assertDontSee('Second Clinic');
        $this->get('http://unmapped.example.test/contact/')->assertOk()->assertDontSee('First Clinic')->assertDontSee('Second Clinic');
        $this->assertNotSame($firstClinic->id, $secondClinic->id);
    }

    public function test_consented_contact_enquiry_is_saved_with_source_and_team_notification(): void
    {
        [$organization, $clinic, $leadExecutive, $superAdmin] = $this->tenantWithLeads('clinic.example.test');

        $response = $this->withHeader('Referer', 'http://clinic.example.test/service/preventive/?email=private%40example.test&utm_source=website')
            ->post('http://clinic.example.test/leads', [
                'clinic_id' => $clinic->id, 'full_name' => 'Synthetic Enquirer', 'email' => 'lead@example.test',
                'phone' => '+919888777666', 'message' => 'Synthetic enquiry details', 'contact_consent' => 'yes', 'company' => '',
            ])->assertRedirect(route('contact'));

        $lead = Lead::firstOrFail();
        $this->assertSame($organization->id, $lead->organization_id);
        $this->assertSame($clinic->id, $lead->clinic_id);
        $this->assertSame('/service/preventive/?utm_source=website', $lead->source_url);
        $this->assertNotNull($lead->contact_consent_at);
        $this->assertStringContainsString($lead->reference, session('lead_received', ''));
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'lead.website_enquiry_received', 'subject_id' => (string) $lead->id]);
        $leadAlert = $leadExecutive->notifications()->firstOrFail();
        $this->assertSame('website_lead_received', $leadAlert->data['type']);
        $this->assertSame($lead->id, $leadAlert->data['lead_id']);
        $this->assertSame('/service/preventive/?utm_source=website', $leadAlert->data['source']);
        $this->assertSame(1, $superAdmin->notifications()->count());
        $this->actingAs($leadExecutive)->get('/lead-executive')->assertOk()->assertSee('New enquiry alert')->assertSee('Synthetic Enquirer');
    }

    public function test_contact_enquiry_requires_consent_and_cannot_target_another_website_tenant(): void
    {
        $first = $this->tenant('first-group', 'first.example.test');
        $firstClinic = $first->clinics()->create(['name' => 'First Clinic', 'slug' => 'first-clinic']);
        $second = $this->tenant('second-group', 'second.example.test');
        $secondClinic = $second->clinics()->create(['name' => 'Second Clinic', 'slug' => 'second-clinic']);
        $payload = ['clinic_id' => $firstClinic->id, 'full_name' => 'Synthetic Enquirer', 'phone' => '9998887777', 'message' => 'Synthetic message'];

        $this->post('http://first.example.test/leads', $payload)->assertSessionHasErrors('contact_consent');
        $this->post('http://first.example.test/leads', array_merge($payload, ['contact_consent' => 'yes', 'clinic_id' => $secondClinic->id]))->assertNotFound();
        $this->assertDatabaseCount('leads', 0);
    }

    public function test_lead_executive_can_claim_and_log_calls_with_clinic_choice(): void
    {
        Notification::fake();
        [$organization, $clinic, $leadExecutive] = $this->tenantWithLeads('clinic.example.test');
        $secondClinic = $organization->clinics()->create(['name' => 'North Clinic', 'slug' => 'north-clinic']);
        $lead = $this->lead($organization, $clinic);

        $this->actingAs($leadExecutive)->get('/lead-executive')->assertOk()->assertSee('New enquiries')->assertSee($lead->reference);
        $this->get(route('organization.leads.index', $organization->slug))->assertOk()->assertSee($lead->reference);
        $this->put(route('organization.leads.assign', [$organization->slug, $lead->id]), ['assigned_to' => $leadExecutive->id])->assertRedirect();
        Notification::assertSentTo($leadExecutive, \App\Notifications\LeadAssigned::class);
        $this->post(route('organization.leads.calls.store', [$organization->slug, $lead->id]), [
            'outcome' => 'callback_requested', 'selected_clinic_id' => $secondClinic->id, 'notes' => 'Synthetic call note',
        ])->assertRedirect();

        $lead->refresh();
        $this->assertSame('contacted', $lead->status);
        $this->assertSame($secondClinic->id, $lead->selected_clinic_id);
        $this->assertDatabaseHas('lead_call_logs', ['lead_id' => $lead->id, 'actor_user_id' => $leadExecutive->id, 'selected_clinic_id' => $secondClinic->id, 'outcome' => 'callback_requested']);
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'lead.assigned', 'subject_id' => (string) $lead->id]);
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'lead.call_logged', 'subject_id' => (string) $lead->id]);
        $this->get(route('organization.leads.show', [$organization->slug, $lead->id]))->assertOk()->assertSee('Synthetic call note')->assertSee('North Clinic');
    }

    public function test_lead_assignment_and_view_are_tenant_scoped(): void
    {
        [$organization, $clinic, $leadExecutive] = $this->tenantWithLeads('clinic.example.test');
        $otherOrganization = Organization::create(['name' => 'Other Group', 'slug' => 'other-group']);
        $otherClinic = $otherOrganization->clinics()->create(['name' => 'Other Clinic', 'slug' => 'other-clinic']);
        $foreignLead = $this->lead($otherOrganization, $otherClinic);
        $lead = $this->lead($organization, $clinic);

        $this->actingAs($leadExecutive)->get(route('organization.leads.show', [$organization->slug, $foreignLead->id]))->assertNotFound();
        $this->get(route('organization.leads.show', [$organization->slug, $lead->id]))->assertOk();
        $this->put(route('organization.leads.assign', [$organization->slug, $lead->id]), ['assigned_to' => $leadExecutive->id])->assertRedirect();
        $this->assertSame($organization->id, $lead->fresh()->organization_id);
    }

    public function test_clinic_scoped_lead_executive_cannot_read_another_clinics_lead(): void
    {
        [$organization, $clinic, $leadExecutive] = $this->tenantWithLeads('clinic.example.test');
        $otherClinic = $organization->clinics()->create(['name' => 'East Clinic', 'slug' => 'east-clinic']);
        $otherLead = $this->lead($organization, $otherClinic);
        $organization->users()->updateExistingPivot($leadExecutive->id, ['clinic_id' => $clinic->id]);

        $this->actingAs($leadExecutive)->get(route('organization.leads.index', $organization->slug))->assertOk()->assertDontSee($otherLead->reference);
        $this->get(route('organization.leads.show', [$organization->slug, $otherLead->id]))->assertNotFound();
    }

    public function test_clinic_routing_falls_back_and_excludes_ineligible_callers(): void
    {
        [$org, $clinic, $primary, $admin] = $this->tenantWithLeads('clinic.example.test');
        $other = $org->clinics()->create(['name' => 'Other', 'slug' => 'other']);
        $backup = User::factory()->create();
        $role = Role::where('key', 'lead-executive')->firstOrFail();
        $org->users()->attach($backup, ['role_id' => $role->id, 'is_active' => true]);
        $url = route('organization.leads.routing', [$org->slug, $clinic->id]);
        $this->actingAs($primary)->put($url, [])->assertForbidden();
        $this->actingAs($admin)->get(route('organization.leads.index', $org->slug))->assertOk()->assertSee('Automatic caller assignment');
        $this->put($url, ['primary' => $admin->id])->assertSessionHasErrors('primary');
        $this->put($url, ['primary' => $primary->id, 'backup' => $backup->id])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('security_audit_logs', ['action' => 'lead.routing_updated']);
        $payload = ['clinic_id' => $clinic->id, 'full_name' => 'Example', 'phone' => '123456789', 'message' => 'Example', 'contact_consent' => 'yes'];
        $this->post('http://clinic.example.test/leads', $payload)->assertRedirect();
        $this->assertSame($primary->id, Lead::firstOrFail()->assigned_to);
        $this->assertSame(0, $backup->notifications()->count());
        $org->users()->updateExistingPivot($primary->id, ['clinic_id' => $other->id]);
        $this->post('http://clinic.example.test/leads', $payload)->assertRedirect();
        $this->assertSame($backup->id, Lead::orderByDesc('id')->first()->assigned_to);
        $this->assertSame(1, $primary->notifications()->count());
        $this->assertSame(1, $backup->notifications()->count());
        $org->users()->updateExistingPivot($backup->id, ['clinic_id' => $clinic->id]);
        $this->actingAs($backup)->post(route('organization.leads.calls.store', [$org->slug, Lead::max('id')]), [
            'selected_clinic_id' => $other->id, 'outcome' => 'answered',
        ])->assertNotFound();
        $this->assertDatabaseCount('lead_call_logs', 0);
    }

    public function test_website_metrics_are_consented_deduplicated_scoped_and_compared(): void
    {
        [$org, $clinic, $caller, $admin] = $this->tenantWithLeads('localhost');
        $other = $this->tenant('other', 'other.test');
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-03-15 10:00:00', 'UTC'));
        $this->get('/')->assertOk()->assertSee('analytics-choice');
        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute('website.events', now()->addHour(), ['page' => 'services']);
        $payload = ['event_id' => (string) \Illuminate\Support\Str::uuid(), 'kind' => 'click'];
        $this->postJson($url, $payload)->assertUnprocessable();
        $payload['consent'] = true;
        $this->postJson($url.'&extra=1', $payload)->assertForbidden();
        $this->postJson($url, $payload)->assertNoContent();
        $this->postJson($url, $payload)->assertNoContent();
        $this->assertDatabaseCount('website_events', 1);
        $this->assertDatabaseHas('website_events', ['organization_id' => $org->id, 'day' => '2026-03-15']);
        foreach ([$org, $org, $other] as $tenant) {
            \Illuminate\Support\Facades\DB::table('website_events')->insert([
                'organization_id' => $tenant->id, 'event_id' => (string) \Illuminate\Support\Str::uuid(),
                'page' => 'services', 'visitor' => 'example', 'kind' => 'click', 'day' => '2026-02-10',
            ]);
        }
        $this->actingAs($caller)->put('/superadmin/analytics', [])->assertForbidden();
        $this->actingAs($admin)->get('/superadmin')->assertOk()->assertSee('Traffic drop alert')->assertSee('-50.0%');
        $this->put('/superadmin/analytics', ['drop_threshold' => 60, 'analytics_timezone' => 'Asia/Kolkata'])->assertSessionHasNoErrors();
        $this->get('/superadmin')->assertOk()->assertDontSee('Traffic drop alert');
        $this->assertSame(['localhost'], $org->fresh()->settings['website_domains']);
    }

    private function tenant(string $slug, string $host): Organization
    {
        return Organization::create(['name' => str($slug)->headline(), 'slug' => $slug, 'settings' => ['website_domains' => [$host]]]);
    }

    private function tenantWithLeads(string $host): array
    {
        $organization = $this->tenant('clinic-group', $host);
        $clinic = $organization->clinics()->create(['name' => 'Central Clinic', 'slug' => 'central-clinic']);
        $permissions = collect(['leads.view', 'leads.manage'])->map(fn ($key) => Permission::firstOrCreate(['key' => $key], ['description' => 'Manage website leads']));
        $leadRole = Role::create(['organization_id' => $organization->id, 'name' => 'Lead Executive', 'key' => 'lead-executive']);
        $leadRole->permissions()->attach($permissions->pluck('id')->all());
        $leadExecutive = User::factory()->create();
        $organization->users()->attach($leadExecutive, ['role_id' => $leadRole->id, 'is_active' => true]);
        $adminRole = Role::create(['organization_id' => $organization->id, 'name' => 'Super Admin', 'key' => 'super-admin']);
        $adminRole->permissions()->attach($permissions->pluck('id')->all());
        $superAdmin = User::factory()->create();
        $organization->users()->attach($superAdmin, ['role_id' => $adminRole->id, 'is_active' => true]);
        return [$organization, $clinic, $leadExecutive, $superAdmin];
    }

    private function lead(Organization $organization, $clinic): Lead
    {
        static $sequence = 0;
        $sequence++;
        return Lead::create([
            'organization_id' => $organization->id, 'clinic_id' => $clinic->id,
            'reference' => sprintf('LD-SYNTH%08d', $sequence), 'full_name' => 'Synthetic Enquirer',
            'email' => 'lead@example.test', 'phone' => '9998887777', 'message' => 'Synthetic enquiry message',
            'source' => 'website', 'source_url' => '/service/preventive/', 'contact_consent_at' => now(), 'status' => 'new',
        ]);
    }
}
