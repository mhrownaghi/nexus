<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\ConnectionTesterService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tenant_id', 'provider_type', 'base_url', 'credentials', 'settings', 'is_active', 'last_test_at', 'last_test_status'])]
class ConnectionConfiguration extends Model
{
    use HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'credentials' => 'encrypted:json',
            'settings' => 'json',
            'is_active' => 'boolean',
            'last_test_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function performTest(): bool
    {
        $result = app(ConnectionTesterService::class)->test($this);

        $this->update([
            'last_test_at' => now(),
            'last_test_status' => $result['status'],
        ]);

        return $result['status'] === 'success';
    }
}
