<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ConnectionConfiguration;
use Illuminate\Support\Facades\Http;
use Throwable;

class ConnectionTesterService
{
    /**
     * @return array{status: 'success'|'failed', message: string}
     */
    public function test(ConnectionConfiguration $config): array
    {
        try {
            $response = Http::timeout(10)->get((string) $config->getAttribute('base_url'));

            if ($response->successful()) {
                return [
                    'status' => 'success',
                    'message' => 'Connection test succeeded.',
                ];
            }

            return [
                'status' => 'failed',
                'message' => "Connection test failed with HTTP status {$response->status()}.",
            ];
        } catch (Throwable) {
            return [
                'status' => 'failed',
                'message' => 'Connection test failed: unable to reach the configured endpoint.',
            ];
        }
    }
}
