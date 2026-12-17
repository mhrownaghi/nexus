<?php

namespace App\Console\Commands;

use App\Core\Repositories\TransferRepository;
use App\Core\Services\HttpTestConnector;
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
        $succeeded = false;

        if (! $connector->validate($payload)) {
            $transferRepository->updateStatus($transferUuid, 'failed', 'Payload validation failed.');

            $this->error('HTTP transfer payload validation failed.');
        } else {
            $succeeded = $connector->dispatch($payload);
        }

        $transferLog = $transferRepository->findById($transferUuid);
        $status = $transferLog?->getAttribute('status') ?? 'unknown';

        $this->info("Transfer UUID: {$transferUuid}");
        $this->info("Final status: {$status}");

        if (! $succeeded && $status === 'failed') {
            $errorMessage = $transferLog?->getAttribute('error_message') ?? 'HTTP dispatch failed.';

            $this->error("HTTP transfer failed: {$errorMessage}");
        }

        return $succeeded ? self::SUCCESS : self::FAILURE;
    }
}
