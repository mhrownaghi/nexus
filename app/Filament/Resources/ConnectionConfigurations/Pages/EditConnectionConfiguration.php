<?php

namespace App\Filament\Resources\ConnectionConfigurations\Pages;

use App\Filament\Resources\ConnectionConfigurations\ConnectionConfigurationResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditConnectionConfiguration extends EditRecord
{
    protected static string $resource = ConnectionConfigurationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ConnectionConfigurationResource::testConnectionAction(),
            DeleteAction::make(),
        ];
    }
}
