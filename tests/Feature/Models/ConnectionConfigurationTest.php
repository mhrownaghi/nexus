<?php

namespace Tests\Feature\Models;

use App\Models\ConnectionConfiguration;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ConnectionConfigurationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_connection_configuration_belongs_to_a_tenant(): void
    {
        $tenant = $this->createTenant();
        $configuration = $this->createConfiguration($tenant);

        $this->assertTrue($configuration->tenant->is($tenant));
    }

    public function test_tenant_has_many_connection_configurations(): void
    {
        $tenant = $this->createTenant();
        $configuration = $this->createConfiguration($tenant);
        $otherTenantConfiguration = $this->createConfiguration($this->createTenant('other-tenant'));

        $this->assertTrue($tenant->connectionConfigurations()->whereKey($configuration)->exists());
        $this->assertFalse($tenant->connectionConfigurations()->whereKey($otherTenantConfiguration)->exists());
        $this->assertCount(1, $tenant->connectionConfigurations()->get());
    }

    public function test_perform_test_updates_last_test_at_and_status_on_success(): void
    {
        $this->travelTo('2026-12-24 10:30:00');
        Http::preventStrayRequests();
        Http::fake([
            'https://shop.example.test' => Http::response(['status' => 'ok'], 200),
        ]);
        $configuration = $this->createConfiguration($this->createTenant());

        $result = $configuration->performTest();

        $this->assertTrue($result);
        $configuration->refresh();
        $this->assertSame('success', $configuration->getAttribute('last_test_status'));
        $this->assertSame('2026-12-24 10:30:00', $configuration->getAttribute('last_test_at')?->toDateTimeString());
        $this->assertDatabaseHas('connection_configurations', [
            'id' => $configuration->getKey(),
            'last_test_status' => 'success',
        ]);
    }

    public function test_perform_test_updates_last_test_at_and_status_on_failure(): void
    {
        $this->travelTo('2026-12-24 11:45:00');
        Http::preventStrayRequests();
        Http::fake([
            'https://shop.example.test' => Http::response(['message' => 'Unavailable'], 503),
        ]);
        $configuration = $this->createConfiguration($this->createTenant());

        $result = $configuration->performTest();

        $this->assertFalse($result);
        $configuration->refresh();
        $this->assertSame('failed', $configuration->getAttribute('last_test_status'));
        $this->assertSame('2026-12-24 11:45:00', $configuration->getAttribute('last_test_at')?->toDateTimeString());
        $this->assertDatabaseHas('connection_configurations', [
            'id' => $configuration->getKey(),
            'last_test_status' => 'failed',
        ]);
    }

    private function createTenant(string $slug = 'acme'): Tenant
    {
        return Tenant::query()->create([
            'name' => ucfirst($slug),
            'slug' => $slug,
            'is_active' => true,
        ]);
    }

    private function createConfiguration(Tenant $tenant): ConnectionConfiguration
    {
        return ConnectionConfiguration::query()->create([
            'tenant_id' => $tenant->getKey(),
            'provider_type' => 'shopify',
            'base_url' => 'https://shop.example.test',
            'credentials' => ['api_key' => 'secret'],
            'settings' => ['sync_interval' => 'hourly'],
            'is_active' => true,
        ]);
    }
}
