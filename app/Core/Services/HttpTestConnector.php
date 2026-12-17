<?php

declare(strict_types=1);

namespace App\Core\Services;

use App\Core\Repositories\TransferRepository;
use App\Models\TransferLog;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Psr\Log\LoggerInterface;

class HttpTestConnector extends BaseConnector
{
    private ?string $transferUuid = null;

    public function __construct(
        LoggerInterface $logger,
        private TransferRepository $transferRepository,
    ) {
        parent::__construct($logger);
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public function receive(array $data): string
    {
        /** @var TransferLog $transferLog */
        $transferLog = $this->transferRepository->create([
            'source_name' => 'http-test',
            'destination_name' => 'jsonplaceholder',
            'payload' => $data,
            'status' => 'pending',
        ]);

        $this->transferUuid = (string) $transferLog->getKey();

        $this->logTransaction('pending', [
            'transfer_uuid' => $this->transferUuid,
            'source_name' => 'http-test',
            'destination_name' => 'jsonplaceholder',
        ]);

        return $this->transferUuid;
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public function validate(array $data): bool
    {
        return array_key_exists('order_id', $data);
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public function dispatch(array $data): bool
    {
        if ($this->transferUuid === null || ! $this->validate($data)) {
            return false;
        }

        try {
            $response = Http::connectTimeout(3)
                ->timeout(10)
                ->post('https://jsonplaceholder.typicode.com/posts', $data);
        } catch (ConnectionException $exception) {
            $this->transferRepository->updateStatus(
                $this->transferUuid,
                'failed',
                $exception->getMessage(),
            );

            $this->logTransaction('failed', [
                'transfer_uuid' => $this->transferUuid,
                'destination_name' => 'jsonplaceholder',
                'error' => 'HTTP connection failed.',
            ]);

            return false;
        }

        if (! $response->successful()) {
            $errorMessage = "HTTP request failed with status code {$response->status()}.";

            $this->transferRepository->updateStatus($this->transferUuid, 'failed', $errorMessage);

            $this->logTransaction('failed', [
                'transfer_uuid' => $this->transferUuid,
                'destination_name' => 'jsonplaceholder',
                'http_status' => $response->status(),
            ]);

            return false;
        }

        $wasUpdated = $this->transferRepository->updateStatus($this->transferUuid, 'delivered');

        if ($wasUpdated) {
            $this->logTransaction('delivered', [
                'transfer_uuid' => $this->transferUuid,
                'destination_name' => 'jsonplaceholder',
                'http_status' => $response->status(),
            ]);
        }

        return $wasUpdated;
    }
}
