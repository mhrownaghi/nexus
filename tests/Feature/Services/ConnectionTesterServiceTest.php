<?php

namespace Tests\Feature\Services;

use App\Models\ConnectionConfiguration;
use App\Services\ConnectionTesterService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ConnectionTesterServiceTest extends TestCase
{
    public function test_successful_http_response_returns_success_status_and_message(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://connector.example.test/health' => Http::response(['status' => 'ok'], 200),
        ]);

        $result = (new ConnectionTesterService)->test($this->configuration());

        $this->assertSame('success', $result['status']);
        $this->assertSame('Connection test succeeded.', $result['message']);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
            && $request->url() === 'https://connector.example.test/health'
        );
    }

    public function test_failed_http_response_returns_failed_status_and_message(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://connector.example.test/health' => Http::response(['message' => 'Unavailable'], 503),
        ]);

        $result = (new ConnectionTesterService)->test($this->configuration());

        $this->assertSame('failed', $result['status']);
        $this->assertSame('Connection test failed with HTTP status 503.', $result['message']);
    }

    public function test_connection_exception_returns_failed_status_gracefully(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://connector.example.test/health' => Http::failedConnection(),
        ]);

        $result = (new ConnectionTesterService)->test($this->configuration());

        $this->assertSame('failed', $result['status']);
        $this->assertSame('Connection test failed: unable to reach the configured endpoint.', $result['message']);
    }

    private function configuration(): ConnectionConfiguration
    {
        return (new ConnectionConfiguration)->forceFill([
            'base_url' => 'https://connector.example.test/health',
        ]);
    }
}
