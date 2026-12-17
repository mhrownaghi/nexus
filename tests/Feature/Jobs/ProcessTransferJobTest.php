<?php

namespace Tests\Feature\Jobs;

use App\Core\Repositories\TransferRepository;
use App\Core\Services\HttpTestConnector;
use App\Core\Services\MockStoreConnector;
use App\Jobs\ProcessTransferJob;
use App\Models\TransferLog;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Tests\TestCase;

class ProcessTransferJobTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_it_dispatches_transfer_payload_using_destination_connector(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'jsonplaceholder.typicode.com/posts' => Http::response(['id' => 101], 201),
        ]);

        $transferLog = (new TransferLog)->forceFill([
            'id' => 'transfer-uuid',
            'destination_name' => 'jsonplaceholder',
            'payload' => ['order_id' => 'order-001'],
            'status' => 'pending',
        ]);
        $transferRepository = Mockery::mock(TransferRepository::class);
        $transferRepository->shouldReceive('findById')->once()->with('transfer-uuid')->andReturn($transferLog);
        $transferRepository->shouldReceive('updateStatus')->once()->with('transfer-uuid', 'delivered')->andReturn(true);
        $this->app->instance(TransferRepository::class, $transferRepository);
        $this->app->instance(LoggerInterface::class, new NullLogger);

        (new ProcessTransferJob('transfer-uuid'))->handle(
            $this->app->make(TransferRepository::class),
            $this->app->make(HttpTestConnector::class),
            $this->app->make(MockStoreConnector::class),
        );

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://jsonplaceholder.typicode.com/posts'
            && $request->header('Idempotency-Key')[0] === 'transfer-uuid'
            && $request->data() === ['order_id' => 'order-001']
        );
    }

    public function test_it_retries_transient_http_errors_instead_of_marking_them_failed_immediately(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'jsonplaceholder.typicode.com/posts' => Http::response(['message' => 'Unavailable'], 503),
        ]);

        $transferLog = (new TransferLog)->forceFill([
            'id' => 'transfer-uuid',
            'destination_name' => 'jsonplaceholder',
            'payload' => ['order_id' => 'order-001'],
            'status' => 'pending',
        ]);
        $transferRepository = Mockery::mock(TransferRepository::class);
        $transferRepository->shouldReceive('findById')->once()->with('transfer-uuid')->andReturn($transferLog);
        $transferRepository->shouldNotReceive('updateStatus');
        $this->app->instance(TransferRepository::class, $transferRepository);
        $this->app->instance(LoggerInterface::class, new NullLogger);

        $this->expectException(RequestException::class);

        (new ProcessTransferJob('transfer-uuid'))->handle(
            $this->app->make(TransferRepository::class),
            $this->app->make(HttpTestConnector::class),
            $this->app->make(MockStoreConnector::class),
        );
    }

    public function test_it_selects_the_mock_store_connector_for_mock_destination_transfers(): void
    {
        $transferLog = (new TransferLog)->forceFill([
            'id' => 'transfer-uuid',
            'destination_name' => 'mock-destination',
            'payload' => ['order_id' => 'order-001', 'amount' => 25],
            'status' => 'pending',
        ]);
        $transferRepository = Mockery::mock(TransferRepository::class);
        $transferRepository->shouldReceive('findById')->once()->with('transfer-uuid')->andReturn($transferLog);
        $transferRepository->shouldReceive('updateStatus')->once()->with('transfer-uuid', 'delivered')->andReturn(true);
        $this->app->instance(TransferRepository::class, $transferRepository);
        $this->app->instance(LoggerInterface::class, new NullLogger);

        (new ProcessTransferJob('transfer-uuid'))->handle(
            $this->app->make(TransferRepository::class),
            $this->app->make(HttpTestConnector::class),
            $this->app->make(MockStoreConnector::class),
        );
    }

    public function test_http_transfer_command_queues_delivery_after_creating_transfer(): void
    {
        Queue::fake([ProcessTransferJob::class]);

        $transferLog = (new TransferLog)->forceFill(['id' => 'transfer-uuid']);
        $transferRepository = Mockery::mock(TransferRepository::class);
        $transferRepository->shouldReceive('create')->once()->andReturn($transferLog);

        $this->app->instance(TransferRepository::class, $transferRepository);
        $this->app->instance(LoggerInterface::class, new NullLogger);

        $this->artisan('test:http-transfer')->assertSuccessful();

        Queue::assertPushed(ProcessTransferJob::class, function (ProcessTransferJob $job): bool {
            return $job->transferUuid === 'transfer-uuid';
        });
    }

    public function test_terminal_failure_marks_transfer_failed_without_logging_payload(): void
    {
        $transferLog = TransferLog::query()->create([
            'source_name' => 'http-test',
            'destination_name' => 'jsonplaceholder',
            'payload' => ['order_id' => 'order-001'],
            'status' => 'pending',
        ]);
        $transferUuid = (string) $transferLog->getKey();
        Log::shouldReceive('error')
            ->once()
            ->withArgs(fn (string $message, array $context): bool => $message === 'Transfer delivery job exhausted its retries.'
                && $context['transfer_uuid'] === $transferUuid
                && $context['exception'] === \RuntimeException::class
            );

        (new ProcessTransferJob($transferUuid))->failed(new \RuntimeException('Connection failed.'));

        $this->assertDatabaseHas('transfers', [
            'id' => $transferLog->getKey(),
            'status' => 'failed',
            'error_message' => 'Transfer delivery failed after retry attempts.',
        ]);
    }
}
