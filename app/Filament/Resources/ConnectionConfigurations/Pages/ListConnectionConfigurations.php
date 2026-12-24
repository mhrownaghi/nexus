<?php

namespace App\Filament\Resources\ConnectionConfigurations\Pages;

use App\Filament\Resources\ConnectionConfigurations\ConnectionConfigurationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListConnectionConfigurations extends ListRecords
{
    protected static string $resource = ConnectionConfigurationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
