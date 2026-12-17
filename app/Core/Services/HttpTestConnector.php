<?php

declare(strict_types=1);

namespace App\Core\Services;

use App\Core\Repositories\TransferRepository;
use App\Models\TransferLog;
use Illuminate\Support\Facades\Http;
use Psr\Log\LoggerInterface;

class HttpTestConnector extends BaseConnector
{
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

        $transferUuid = (string) $transferLog->getKey();

        $this->logTransaction('pending', [
            'transfer_uuid' => $transferUuid,
            'source_name' => 'http-test',
            'destination_name' => 'jsonplaceholder',
        ]);

        return $transferUuid;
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
    public function dispatch(array $data, string $transferUuid): bool
    {
        if (! $this->validate($data)) {
            return false;
        }

        $response = Http::connectTimeout(3)
            ->timeout(10)
            ->withHeader('Idempotency-Key', $transferUuid)
            ->post('https://jsonplaceholder.typicode.com/posts', $data);

        if ($response->serverError() || in_array($response->status(), [408, 429], true)) {
            $response->throw();
        }

        if (! $response->successful()) {
            $errorMessage = "HTTP request failed with status code {$response->status()}.";

            $this->transferRepository->updateStatus($transferUuid, 'failed', $errorMessage);

            $this->logTransaction('failed', [
                'transfer_uuid' => $transferUuid,
                'destination_name' => 'jsonplaceholder',
                'http_status' => $response->status(),
            ]);

            return false;
        }

        $wasUpdated = $this->transferRepository->updateStatus($transferUuid, 'delivered');

        if ($wasUpdated) {
            $this->logTransaction('delivered', [
                'transfer_uuid' => $transferUuid,
                'destination_name' => 'jsonplaceholder',
                'http_status' => $response->status(),
            ]);
        }

        return $wasUpdated;
    }
}
