<?php

namespace App\Filament\Resources\BookingResource\RelationManagers;

use App\Domains\Booking\Models\BookingStatusHistory;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class StatusHistoryRelationManager extends RelationManager
{
    protected static ?string $model = BookingStatusHistory::class;

    protected static ?string $title = 'История статусов';

    protected static ?string $label = 'запись';

    protected static ?string $pluralLabel = 'История статусов';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Статус')
                    ->colors([
                        'warning' => 'pending',
                        'success' => 'confirmed',
                        'info' => 'checked_in',
                        'gray' => 'checked_out',
                        'danger' => 'cancelled',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Ожидает',
                        'confirmed' => 'Подтверждено',
                        'checked_in' => 'Заселён',
                        'checked_out' => 'Выселен',
                        'cancelled' => 'Отменено',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('notes')
                    ->label('Заметки')
                    ->limit(50),
                Tables\Columns\TextColumn::make('changed_by')
                    ->label('Кто изменил'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Время')
                    ->dateTime(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Ожидает',
                        'confirmed' => 'Подтверждено',
                        'checked_in' => 'Заселён',
                        'checked_out' => 'Выселен',
                        'cancelled' => 'Отменено',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}