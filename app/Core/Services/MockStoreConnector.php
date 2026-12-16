<?php

declare(strict_types=1);

namespace App\Core\Services;

use App\Core\Repositories\TransferRepository;
use App\Models\TransferLog;
use Psr\Log\LoggerInterface;

class MockStoreConnector extends BaseConnector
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
            'source_name' => 'mock-store',
            'destination_name' => 'mock-destination',
            'payload' => $data,
            'status' => 'pending',
        ]);

        $this->transferUuid = (string) $transferLog->getKey();

        $this->logTransaction('pending', [
            'transfer_uuid' => $this->transferUuid,
            'source_name' => 'mock-store',
            'destination_name' => 'mock-destination',
        ]);

        return $this->transferUuid;
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public function validate(array $data): bool
    {
        return array_key_exists('order_id', $data) && array_key_exists('amount', $data);
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public function dispatch(array $data): bool
    {
        if ($this->transferUuid === null || ! $this->validate($data)) {
            return false;
        }

        $wasUpdated = $this->transferRepository->updateStatus($this->transferUuid, 'delivered');

        if ($wasUpdated) {
            $this->logTransaction('delivered', [
                'transfer_uuid' => $this->transferUuid,
                'destination_name' => 'mock-destination',
            ]);
        }

        return $wasUpdated;
    }
}
