<?php

namespace Tests\Feature;

use Tests\TestCase;

class DeploymentCheckTest extends TestCase
{
    public function test_local_configuration_blocks_release_without_exposing_secrets(): void
    {
        config(['app.debug' => true, 'session.secure' => false, 'app.key' => 'synthetic-sensitive-value']);
        $this->artisan('deployment:check')
            ->expectsOutput('FAIL - Debug disabled')
            ->expectsOutput('FAIL - Secure session cookies')
            ->doesntExpectOutputToContain('synthetic-sensitive-value')
            ->assertFailed();
    }
}