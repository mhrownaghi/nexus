<?php

declare(strict_types=1);

namespace App\Core\Contracts;

interface ConnectorInterface
{
    /**
     * @param  array<array-key, mixed>  $data
     */
    public function receive(array $data): string;

    /**
     * @param  array<array-key, mixed>  $data
     */
    public function validate(array $data): bool;

    /**
     * @param  array<array-key, mixed>  $data
     */
    public function dispatch(array $data, string $transferUuid): bool;
}
