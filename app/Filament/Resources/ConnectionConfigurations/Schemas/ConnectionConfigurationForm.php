<?php

namespace App\Filament\Resources\ConnectionConfigurations\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ConnectionConfigurationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('provider_type')
                    ->required(),
                TextInput::make('base_url')
                    ->url()
                    ->required(),
                KeyValue::make('credentials')
                    ->required(),
                KeyValue::make('settings'),
                Toggle::make('is_active')
                    ->default(true)
                    ->required(),
                DateTimePicker::make('last_test_at'),
                TextInput::make('last_test_status')
                    ->default(null),
            ]);
    }
}
