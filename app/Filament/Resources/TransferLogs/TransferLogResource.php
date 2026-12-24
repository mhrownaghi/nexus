<?php

namespace App\Filament\Resources\TransferLogs;

use App\Filament\Resources\TransferLogs\Pages\ManageTransferLogs;
use App\Jobs\ProcessTransferJob;
use App\Models\TransferLog;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TransferLogResource extends Resource
{
    protected static ?string $model = TransferLog::class;

    protected static bool $isScopedToTenant = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('UUID')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('source_name')->searchable(),
                TextColumn::make('destination_name')->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'delivered' => 'success',
                        'pending' => 'warning',
                        'failed' => 'danger',
                        'processing' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'processing' => 'Processing',
                        'delivered' => 'Delivered',
                        'failed' => 'Failed',
                    ]),
            ])
            ->recordAction('view')
            ->recordActions([
                Action::make('view')
                    ->label('View transfer details')
                    ->icon(Heroicon::Eye)
                    ->modalHeading('Transfer details')
                    ->modalSubmitAction(false)
                    ->modalContent(fn (TransferLog $record) => view('filament.transfer-log-details', [
                        'payload' => json_encode($record->getAttribute('payload'), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                        'errorMessage' => $record->getAttribute('error_message'),
                    ])),
                Action::make('retry_transfer')
                    ->label('Retry Transfer')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('warning')
                    ->visible(fn (TransferLog $record): bool => $record->getAttribute('status') === 'failed')
                    ->requiresConfirmation()
                    ->action(function (TransferLog $record): void {
                        if ($record->getAttribute('status') !== 'failed') {
                            return;
                        }

                        ProcessTransferJob::dispatch((string) $record->getKey());

                        Notification::make()
                            ->title('Transfer queued for retry')
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTransferLogs::route('/'),
        ];
    }
}
