<?php

namespace App\Console\Commands;

use App\Core\Repositories\TransferRepository;
use App\Core\Services\HttpTestConnector;
use App\Jobs\ProcessTransferJob;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('test:http-transfer')]
#[Description('Run an HTTP-backed mock transfer to JSONPlaceholder.')]
class TestHttpTransfer extends Command
{
    public function handle(HttpTestConnector $connector, TransferRepository $transferRepository): int
    {
        $payload = [
            'order_id' => 'http-test-order-001',
            'title' => 'Nexus Connector test transfer',
            'body' => 'HTTP integration test payload.',
            'userId' => 1,
        ];

        $transferUuid = $connector->receive($payload);
        $isValid = $connector->validate($payload);

        if (! $isValid) {
            $transferRepository->updateStatus($transferUuid, 'failed', 'Payload validation failed.');

            $this->error('HTTP transfer payload validation failed.');
        } else {
            ProcessTransferJob::dispatch($transferUuid)->afterCommit();
        }

        $this->info("Transfer UUID: {$transferUuid}");
        $this->info('Status: '.($isValid ? 'queued' : 'failed'));

        return $isValid ? self::SUCCESS : self::FAILURE;
    }
}
