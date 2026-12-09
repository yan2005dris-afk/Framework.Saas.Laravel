<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    public function test_laravel_liveness_endpoint_reports_up(): void
    {
        $this->getJson('/up')->assertOk()->assertJsonPath('status', 'up');
    }

    public function test_versioned_service_health_reports_catalog_metadata(): void
    {
        $this->getJson('/api/v1/health')->assertOk()->assertExactJson([
            'status' => 'up',
            'service' => 'catalog',
            'version' => '0.1.0',
        ]);
    }
}
