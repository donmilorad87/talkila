<?php

namespace Tests\Feature\Api;

use App\Realtime\Hub;
use Tests\Fakes\FakeHub;
use Tests\TestCase;

/**
 * GET /v1/health is what the deploy smoke test and uptime checks call.
 */
class HealthTest extends TestCase
{
    public function test_health_reports_app_and_database_ok(): void
    {
        $response = $this->getJson('/v1/health');

        $response->assertOk()
            ->assertExactJson(['status' => 'ok', 'database' => 'ok']);
    }

    public function test_health_reports_the_realtime_hub_when_broadcasting_goes_through_it(): void
    {
        $hub = new FakeHub;
        $this->app->instance(Hub::class, $hub);
        config(['broadcasting.default' => 'hub']);

        $this->getJson('/v1/health')->assertOk()->assertExactJson(['status' => 'ok', 'database' => 'ok', 'hub' => 'ok']);

        // The site still works without live events (pages reconnect): reported, not a failed health check.
        $hub->down = true;
        $this->getJson('/v1/health')->assertOk()->assertExactJson(['status' => 'ok', 'database' => 'ok', 'hub' => 'down']);
    }

    public function test_health_rejects_writes(): void
    {
        $this->postJson('/v1/health')->assertStatus(405);
    }
}
