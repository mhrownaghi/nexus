<?php

declare(strict_types=1);

namespace App\Core\Services;

use App\Core\Contracts\ConnectorInterface;
use Psr\Log\LoggerInterface;

abstract class BaseConnector implements ConnectorInterface
{
    public function __construct(protected LoggerInterface $logger) {}

    /**
     * @param  array<array-key, mixed>  $data
     */
    abstract public function receive(array $data): string;

    /**
     * @param  array<array-key, mixed>  $data
     */
    abstract public function validate(array $data): bool;

    /**
     * @param  array<array-key, mixed>  $data
     */
    abstract public function dispatch(array $data, string $transferUuid): bool;

    /**
     * Log a transaction using sanitized metadata; never pass raw payloads or secrets.
     *
     * @param  array<array-key, mixed>  $context
     */
    protected function logTransaction(string $status, array $context): void
    {
        $this->logger->info('Connector payload transaction.', [
            ...$context,
            'status' => $status,
        ]);
    }
}
