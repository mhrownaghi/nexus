<?php

namespace Tests\Feature\Core\Services;

use App\Core\Repositories\TransferRepository;
use App\Core\Services\HttpTestConnector;
use App\Models\TransferLog;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Mockery;
use Psr\Log\LoggerInterface;
use Tests\TestCase;

class HttpTestConnectorTest extends TestCase
{
    public function test_successful_http_request_marks_transfer_as_delivered(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'jsonplaceholder.typicode.com/posts' => Http::response(['id' => 101], 201),
        ]);

        $transferLog = (new TransferLog)->forceFill(['id' => 'transfer-uuid']);
        $transferRepository = Mockery::mock(TransferRepository::class);
        $transferRepository->shouldReceive('create')->once()->andReturn($transferLog);
        $transferRepository->shouldReceive('updateStatus')
            ->once()
            ->with('transfer-uuid', 'delivered')
            ->andReturn(true);

        $connector = new HttpTestConnector($this->app->make(LoggerInterface::class), $transferRepository);
        $payload = ['order_id' => 'order-001', 'amount' => 42.50];

        $transferUuid = $connector->receive($payload);
        $wasDelivered = $connector->dispatch($payload);

        $this->assertSame('transfer-uuid', $transferUuid);
        $this->assertTrue($wasDelivered);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://jsonplaceholder.typicode.com/posts'
            && $request->method() === 'POST'
            && $request->data() === $payload
        );
    }

    public function test_non_success_http_response_marks_transfer_as_failed(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'jsonplaceholder.typicode.com/posts' => Http::response(['message' => 'Unavailable'], 503),
        ]);

        $transferRepository = $this->repositoryMockForStatusUpdate(
            'failed',
            'HTTP request failed with status code 503.',
        );
        $connector = new HttpTestConnector($this->app->make(LoggerInterface::class), $transferRepository);
        $payload = ['order_id' => 'order-002'];

        $connector->receive($payload);
        $wasDelivered = $connector->dispatch($payload);

        $this->assertFalse($wasDelivered);
    }

    public function test_connection_error_marks_transfer_as_failed(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'jsonplaceholder.typicode.com/posts' => Http::failedConnection(),
        ]);

        $transferRepository = Mockery::mock(TransferRepository::class);
        $transferRepository->shouldReceive('create')
            ->once()
            ->andReturn((new TransferLog)->forceFill(['id' => 'transfer-uuid']));
        $transferRepository->shouldReceive('updateStatus')
            ->once()
            ->withArgs(fn (string $uuid, string $status, ?string $errorMessage): bool => $uuid === 'transfer-uuid'
                && $status === 'failed'
                && $errorMessage !== null
            )
            ->andReturn(true);

        $connector = new HttpTestConnector($this->app->make(LoggerInterface::class), $transferRepository);
        $payload = ['order_id' => 'order-003'];

        $connector->receive($payload);
        $wasDelivered = $connector->dispatch($payload);

        $this->assertFalse($wasDelivered);
    }

    public function test_payload_without_order_id_is_rejected_without_sending_request(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'jsonplaceholder.typicode.com/posts' => Http::response(['id' => 101], 201),
        ]);

        $transferRepository = Mockery::mock(TransferRepository::class);
        $transferRepository->shouldReceive('create')
            ->once()
            ->andReturn((new TransferLog)->forceFill(['id' => 'transfer-uuid']));
        $transferRepository->shouldNotReceive('updateStatus');

        $connector = new HttpTestConnector($this->app->make(LoggerInterface::class), $transferRepository);
        $payload = ['amount' => 42.50];

        $connector->receive($payload);
        $isValid = $connector->validate($payload);
        $wasDispatched = $connector->dispatch($payload);

        $this->assertFalse($isValid);
        $this->assertFalse($wasDispatched);
        Http::assertNothingSent();
    }

    private function repositoryMockForStatusUpdate(string $status, string $errorMessage): TransferRepository
    {
        $transferRepository = Mockery::mock(TransferRepository::class);
        $transferRepository->shouldReceive('create')
            ->once()
            ->andReturn((new TransferLog)->forceFill(['id' => 'transfer-uuid']));
        $transferRepository->shouldReceive('updateStatus')
            ->once()
            ->with('transfer-uuid', $status, $errorMessage)
            ->andReturn(true);

        return $transferRepository;
    }
}
