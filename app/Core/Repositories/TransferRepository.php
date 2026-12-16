<?php

declare(strict_types=1);

namespace App\Core\Repositories;

use App\Models\TransferLog;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * @implements BaseRepository<TransferLog>
 */
class TransferRepository implements BaseRepository
{
    /**
     * @return Collection<int, TransferLog>
     */
    public function all(): Collection
    {
        return TransferLog::query()->get();
    }

    public function findById(int|string $id): ?Model
    {
        return TransferLog::query()->find($id);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Model
    {
        return TransferLog::query()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int|string $id, array $data): bool
    {
        $transferLog = TransferLog::query()->find($id);

        return $transferLog?->update($data) ?? false;
    }

    public function delete(int|string $id): bool
    {
        $transferLog = TransferLog::query()->find($id);

        return $transferLog?->delete() ?? false;
    }

    public function updateStatus(string $uuid, string $status, ?string $errorMessage = null): bool
    {
        return TransferLog::query()
            ->whereKey($uuid)
            ->update([
                'status' => $status,
                'error_message' => $errorMessage,
            ]) > 0;
    }
}
