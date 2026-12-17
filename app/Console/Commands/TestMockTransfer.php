<?php

namespace App\Console\Commands;

use App\Core\Repositories\TransferRepository;
use App\Core\Services\MockStoreConnector;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('test:mock-transfer')]
#[Description('Run the mock store transfer pipeline.')]
class TestMockTransfer extends Command
{
    public function handle(MockStoreConnector $connector, TransferRepository $transferRepository): int
    {
        $payload = [
            'order_id' => 'mock-order-001',
            'amount' => 99.95,
        ];

        $transferUuid = $connector->receive($payload);

        if (! $connector->validate($payload)) {
            $transferRepository->updateStatus($transferUuid, 'failed', 'Payload validation failed.');

            $this->error('Mock transfer payload validation failed.');

            return self::FAILURE;
        }

        if (! $connector->dispatch($payload, $transferUuid)) {
            $transferRepository->updateStatus($transferUuid, 'failed', 'Mock dispatch failed.');

            $this->error('Mock transfer dispatch failed.');

            return self::FAILURE;
        }

        $transferLog = $transferRepository->findById($transferUuid);

        $this->info("Transfer UUID: {$transferUuid}");
        $this->info('Final status: '.($transferLog?->getAttribute('status') ?? 'unknown'));

        return self::SUCCESS;
    }
}
