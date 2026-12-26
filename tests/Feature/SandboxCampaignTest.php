<?php
namespace Tests\Feature;

use App\Models\Organization;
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
        $this->assertDatabaseHas('message_outbox',['id'=>$message,'attempts'=>2,'status'=>'simulated','outcome'=>'sandbox-receipt']);
    }
}
