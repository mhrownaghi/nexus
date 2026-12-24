<?php

namespace App\Filament\Resources\ConnectionConfigurations;

use App\Filament\Resources\ConnectionConfigurations\Pages\CreateConnectionConfiguration;
use App\Filament\Resources\ConnectionConfigurations\Pages\EditConnectionConfiguration;
use App\Filament\Resources\ConnectionConfigurations\Pages\ListConnectionConfigurations;
use App\Filament\Resources\ConnectionConfigurations\Schemas\ConnectionConfigurationForm;
use App\Filament\Resources\ConnectionConfigurations\Tables\ConnectionConfigurationsTable;
use App\Models\ConnectionConfiguration;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ConnectionConfigurationResource extends Resource
{
    protected static ?string $model = ConnectionConfiguration::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return ConnectionConfigurationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ConnectionConfigurationsTable::configure($table);
    }

    public static function testConnectionAction(): Action
    {
        return Action::make('test_connection')
            ->label('Test Connection')
            ->action(function (ConnectionConfiguration $record): void {
                $isSuccessful = $record->performTest();

                $notification = Notification::make()
                    ->title($isSuccessful ? 'Connection test succeeded' : 'Connection test failed')
                    ->body($isSuccessful
                        ? 'The connection configuration is reachable.'
                        : 'The connection configuration could not be reached.');

                if ($isSuccessful) {
                    $notification->success();
                } else {
                    $notification->danger();
                }

                $notification->send();
            });
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListConnectionConfigurations::route('/'),
            'create' => CreateConnectionConfiguration::route('/create'),
            'edit' => EditConnectionConfiguration::route('/{record}/edit'),
        ];
    }
}
