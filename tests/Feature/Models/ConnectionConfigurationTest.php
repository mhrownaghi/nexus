<?php

namespace Tests\Feature\Models;

use App\Models\ConnectionConfiguration;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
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
