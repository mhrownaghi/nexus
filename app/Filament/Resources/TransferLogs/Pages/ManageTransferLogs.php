<?php

namespace App\Filament\Resources\TransferLogs\Pages;

use App\Filament\Resources\TransferLogs\TransferLogResource;
use Filament\Resources\Pages\ManageRecords;

class ManageTransferLogs extends ManageRecords
{
    protected static string $resource = TransferLogResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
