<?php

namespace App\Jobs;

use App\Core\Repositories\TransferRepository;
use App\Core\Services\HttpTestConnector;
use App\Core\Services\MockStoreConnector;
use App\Models\TransferLog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessTransferJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public function __construct(public string $transferUuid) {}

    public function handle(
        TransferRepository $transferRepository,
        HttpTestConnector $httpTestConnector,
        MockStoreConnector $mockStoreConnector,
    ): void {
        $transferLog = $transferRepository->findById($this->transferUuid);

        if (! $transferLog instanceof TransferLog || $transferLog->getAttribute('status') === 'delivered') {
            return;
        }

        $payload = $transferLog->getAttribute('payload');

        if (! is_array($payload)) {
            $transferRepository->updateStatus($this->transferUuid, 'failed', 'Transfer payload is invalid.');

            return;
        }

        $connector = match ($transferLog->getAttribute('destination_name')) {
            'jsonplaceholder' => $httpTestConnector,
            'mock-destination' => $mockStoreConnector,
            default => null,
        };

        if ($connector === null) {
            $transferRepository->updateStatus($this->transferUuid, 'failed', 'Unsupported transfer destination.');

            return;
        }

        if (! $connector->validate($payload)) {
            $transferRepository->updateStatus($this->transferUuid, 'failed', 'Payload validation failed.');

            return;
        }

        $connector->dispatch($payload, $this->transferUuid);
    }

    public function failed(?Throwable $exception): void
    {
        TransferLog::query()
            ->whereKey($this->transferUuid)
            ->update([
                'status' => 'failed',
                'error_message' => 'Transfer delivery failed after retry attempts.',
            ]);

        Log::error('Transfer delivery job exhausted its retries.', [
            'transfer_uuid' => $this->transferUuid,
            'exception' => $exception === null ? null : $exception::class,
        ]);
    }
}
