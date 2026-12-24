<?php

namespace App\Filament\Resources\ConnectionConfigurations\Pages;

use App\Filament\Resources\ConnectionConfigurations\ConnectionConfigurationResource;
use Filament\Resources\Pages\CreateRecord;

class CreateConnectionConfiguration extends CreateRecord
{
    protected static string $resource = ConnectionConfigurationResource::class;
}
