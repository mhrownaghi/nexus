<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\ConnectionConfigurations\ConnectionConfigurationResource;
use App\Filament\Resources\ConnectionConfigurations\Pages\CreateConnectionConfiguration;
use App\Filament\Resources\ConnectionConfigurations\Pages\EditConnectionConfiguration;
use App\Filament\Resources\ConnectionConfigurations\Pages\ListConnectionConfigurations;
use App\Models\ConnectionConfiguration;
use App\Models\Tenant;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class ConnectionConfigurationResourceTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_listing_only_shows_connection_configurations_for_the_current_tenant(): void
    {
        $currentTenant = $this->createTenant('current-tenant');
        $otherTenant = $this->createTenant('other-tenant');
        $currentTenantConfiguration = $this->createConfiguration($currentTenant);
        $otherTenantConfiguration = $this->createConfiguration($otherTenant);

        $this->actingAsTenantUser($currentTenant);

        Livewire::test(ListConnectionConfigurations::class)
            ->assertCanSeeTableRecords([$currentTenantConfiguration])
            ->assertCanNotSeeTableRecords([$otherTenantConfiguration]);
    }

    public function test_creating_a_configuration_assigns_the_current_tenant_automatically(): void
    {
        $currentTenant = $this->createTenant();
        $this->actingAsTenantUser($currentTenant);

        Livewire::test(CreateConnectionConfiguration::class)
            ->fillForm([
                'provider_type' => 'shopify',
                'base_url' => 'https://shop.example.test',
                'credentials' => ['api_key' => 'secret'],
                'settings' => ['sync_interval' => 'hourly'],
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $configuration = ConnectionConfiguration::query()->withoutGlobalScopes()->sole();

        $this->assertSame($currentTenant->getKey(), $configuration->getAttribute('tenant_id'));
        $this->assertSame(['api_key' => 'secret'], $configuration->getAttribute('credentials'));
        $this->assertSame(['sync_interval' => 'hourly'], $configuration->getAttribute('settings'));
    }

    public function test_user_cannot_access_or_edit_another_tenants_configuration(): void
    {
        $tenantA = $this->createTenant('tenant-a');
        $tenantB = $this->createTenant('tenant-b');
        $configurationB = $this->createConfiguration($tenantB, [
            'base_url' => 'https://tenant-b.example.test',
        ]);
        $this->actingAsTenantUser($tenantA);

        $this->assertNull(
            ConnectionConfigurationResource::resolveRecordRouteBinding($configurationB->getKey()),
        );

        Livewire::test(EditConnectionConfiguration::class, [
            'record' => $configurationB->getKey(),
        ])->assertNotFound();
    }

    public function test_configuration_can_be_updated_within_the_current_tenant(): void
    {
        $tenant = $this->createTenant();
        $configuration = $this->createConfiguration($tenant);
        $this->actingAsTenantUser($tenant);

        Livewire::test(EditConnectionConfiguration::class, [
            'record' => $configuration->getKey(),
        ])
            ->fillForm([
                'provider_type' => 'woocommerce',
                'base_url' => 'https://updated.example.test',
                'credentials' => ['api_key' => 'updated-secret'],
                'settings' => ['sync_interval' => 'daily'],
                'is_active' => false,
                'last_test_status' => 'passed',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $configuration->refresh();

        $this->assertSame($tenant->getKey(), $configuration->getAttribute('tenant_id'));
        $this->assertSame('woocommerce', $configuration->getAttribute('provider_type'));
        $this->assertSame('https://updated.example.test', $configuration->getAttribute('base_url'));
        $this->assertSame(['api_key' => 'updated-secret'], $configuration->getAttribute('credentials'));
        $this->assertSame(['sync_interval' => 'daily'], $configuration->getAttribute('settings'));
        $this->assertFalse($configuration->getAttribute('is_active'));
        $this->assertSame('passed', $configuration->getAttribute('last_test_status'));
    }

    public function test_configuration_can_be_deleted(): void
    {
        $tenant = $this->createTenant();
        $configuration = $this->createConfiguration($tenant);
        $this->actingAsTenantUser($tenant);

        Livewire::test(EditConnectionConfiguration::class, [
            'record' => $configuration->getKey(),
        ])
            ->callAction(DeleteAction::class)
            ->assertHasNoActionErrors();

        $this->assertDatabaseMissing('connection_configurations', [
            'id' => $configuration->getKey(),
        ]);
    }

    public function test_validation_requires_provider_type_base_url_and_credentials(): void
    {
        $tenant = $this->createTenant();
        $this->actingAsTenantUser($tenant);

        Livewire::test(CreateConnectionConfiguration::class)
            ->fillForm([
                'provider_type' => null,
                'base_url' => null,
                'credentials' => [],
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasFormErrors([
                'provider_type' => 'required',
                'base_url' => 'required',
                'credentials' => 'required',
            ]);

        $this->assertDatabaseCount('connection_configurations', 0);
    }

    public function test_validation_rejects_an_invalid_base_url(): void
    {
        $tenant = $this->createTenant();
        $this->actingAsTenantUser($tenant);

        Livewire::test(CreateConnectionConfiguration::class)
            ->fillForm([
                'provider_type' => 'shopify',
                'base_url' => 'not-a-valid-url',
                'credentials' => ['api_key' => 'secret'],
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasFormErrors([
                'base_url' => 'url',
            ]);

        $this->assertDatabaseCount('connection_configurations', 0);
    }

    public function test_table_test_connection_action_updates_configuration_and_notifies_success(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://shop.example.test' => Http::response(['status' => 'ok'], 200),
        ]);
        $tenant = $this->createTenant();
        $configuration = $this->createConfiguration($tenant);
        $this->actingAsTenantUser($tenant);

        Livewire::test(ListConnectionConfigurations::class)
            ->callTableAction('test_connection', $configuration)
            ->assertNotified('Connection test succeeded');

        $configuration->refresh();

        $this->assertSame('success', $configuration->getAttribute('last_test_status'));
        $this->assertNotNull($configuration->getAttribute('last_test_at'));
    }

    public function test_edit_page_test_connection_action_updates_configuration_and_notifies_failure(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://shop.example.test' => Http::failedConnection(),
        ]);
        $tenant = $this->createTenant();
        $configuration = $this->createConfiguration($tenant);
        $this->actingAsTenantUser($tenant);

        Livewire::test(EditConnectionConfiguration::class, [
            'record' => $configuration->getKey(),
        ])
            ->callAction('test_connection')
            ->assertNotified('Connection test failed');

        $configuration->refresh();

        $this->assertSame('failed', $configuration->getAttribute('last_test_status'));
        $this->assertNotNull($configuration->getAttribute('last_test_at'));
    }

    private function actingAsTenantUser(Tenant $tenant): void
    {
        $this->actingAs(User::factory()->create());

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::bootCurrentPanel();
        Filament::setTenant($tenant);
    }

    private function createTenant(string $slug = 'acme'): Tenant
    {
        return Tenant::query()->create([
            'name' => ucfirst($slug),
            'slug' => $slug,
            'is_active' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createConfiguration(Tenant $tenant, array $overrides = []): ConnectionConfiguration
    {
        return ConnectionConfiguration::query()->create([
            'tenant_id' => $tenant->getKey(),
            'provider_type' => 'shopify',
            'base_url' => 'https://shop.example.test',
            'credentials' => ['api_key' => 'secret'],
            'settings' => ['sync_interval' => 'hourly'],
            'is_active' => true,
            ...$overrides,
        ]);
    }
}
