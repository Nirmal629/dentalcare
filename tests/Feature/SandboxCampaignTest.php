<?php
namespace Tests\Feature;

use App\Models\Organization;
use App\Models\IntegrationConfiguration;
use App\Models\IntegrationExecution;
use App\Services\SandboxMessageProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class SandboxCampaignTest extends TestCase
{
    use RefreshDatabase;

    public function test_transient_failure_is_retried_once_due_and_simulated_delivery_is_terminal(): void
    {
        $organization = Organization::create(['name'=>'Test clinic','slug'=>'test-clinic']);
        $tenant = ['organization_id'=>$organization->id];
        $recipient = DB::table('message_preferences')->insertGetId($tenant + [
            'name'=>'Test recipient','destination'=>'recipient@example.test','channel'=>'email',
            'unsubscribe_token'=>Str::uuid()->toString(),'consented_at'=>now(),
        ]);
        $template = DB::table('message_templates')->insertGetId($tenant + [
            'key'=>'recall','subject'=>'Recall','body'=>'Appointment reminder','approved'=>true,
        ]);
        $message = DB::table('message_outbox')->insertGetId($tenant + [
            'preference_id'=>$recipient,'template_id'=>$template,'queued_at'=>now(),
        ]);
        $provider = $this->mock(SandboxMessageProvider::class);
        $provider->shouldReceive('simulate')->once()->ordered()->andThrow(new \RuntimeException());
        $provider->shouldReceive('simulate')->once()->ordered()->andReturn('sandbox-receipt');
        $this->artisan('messages:simulate')->assertSuccessful();
        $this->artisan('messages:simulate')->assertSuccessful();
        $this->assertDatabaseHas('message_outbox',['id'=>$message,'attempts'=>1,'status'=>'retry']);
        $this->travel(6)->minutes();
        $this->artisan('messages:simulate')->assertSuccessful();
        $this->artisan('messages:simulate')->assertSuccessful();
        $delivery = DB::table('message_outbox')->where('id', $message)->first();
        $this->assertSame(2, $delivery->attempts);
        $this->assertSame('simulated', $delivery->status);
        $this->assertStringStartsWith('sim-', $delivery->outcome);
    }

    public function test_disabled_email_integration_suppresses_campaign_without_provider_execution(): void
    {
        $organization = Organization::create(['name' => 'Disabled clinic', 'slug' => 'disabled-clinic']);
        IntegrationConfiguration::create([
            'organization_id' => $organization->id,
            'scope_key' => 'organization',
            'integration_key' => 'email',
            'mode' => 'disabled',
            'enabled' => false,
            'settings' => ['credentials' => []],
        ]);
        $recipient = DB::table('message_preferences')->insertGetId([
            'organization_id' => $organization->id,
            'name' => 'Synthetic recipient',
            'destination' => 'recipient@example.test',
            'channel' => 'email',
            'unsubscribe_token' => Str::uuid()->toString(),
            'consented_at' => now(),
        ]);
        $template = DB::table('message_templates')->insertGetId([
            'organization_id' => $organization->id,
            'key' => 'recall',
            'subject' => 'Recall',
            'body' => 'Appointment reminder',
            'approved' => true,
        ]);
        $message = DB::table('message_outbox')->insertGetId([
            'organization_id' => $organization->id,
            'preference_id' => $recipient,
            'template_id' => $template,
            'queued_at' => now(),
        ]);
        $provider = $this->mock(SandboxMessageProvider::class);
        $provider->shouldNotReceive('simulate');

        $this->artisan('messages:simulate')->assertSuccessful();

        $this->assertDatabaseHas('message_outbox', [
            'id' => $message,
            'status' => 'disabled',
            'attempts' => 0,
        ]);
        $this->assertSame(0, IntegrationExecution::count());
    }
}
