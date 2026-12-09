<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    public function test_liveness_endpoint_reports_up(): void
    {
        $this->getJson('/up')->assertOk()->assertJsonPath('status', 'up');
    }

    public function test_versioned_health_matches_the_platform_contract(): void
    {
        $this->getJson('/api/v1/health')->assertOk()->assertExactJson([
            'status' => 'up', 'service' => 'identity', 'version' => '0.1.0',
        ]);
    }
}
