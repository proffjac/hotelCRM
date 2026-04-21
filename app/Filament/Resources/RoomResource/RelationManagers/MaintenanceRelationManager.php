<?php

namespace App\Filament\Resources\RoomResource\RelationManagers;

use App\Domains\Room\Models\RoomMaintenance;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class MaintenanceRelationManager extends RelationManager
{
    protected static ?string $model = RoomMaintenance::class;

    protected static ?string $title = 'Обслуживание';

    protected static ?string $label = 'запись';

    protected static ?string $pluralLabel = 'Записи обслуживания';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('type')
                    ->label('Тип')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'routine' => 'Плановое',
                        'repair' => 'Ремонт',
                        'inspection' => 'Проверка',
                        default => $state,
                    }),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Статус')
                    ->colors([
                        'warning' => 'scheduled',
                        'info' => 'in_progress',
                        'success' => 'completed',
                        'danger' => 'cancelled',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'scheduled' => 'Запланировано',
                        'in_progress' => 'В процессе',
                        'completed' => 'Завершено',
                        'cancelled' => 'Отменено',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('scheduled_date')
                    ->label('Дата')
                    ->date(),
                Tables\Columns\TextColumn::make('description')
                    ->label('Описание')
                    ->limit(50),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'scheduled' => 'Запланировано',
                        'in_progress' => 'В процессе',
                        'completed' => 'Завершено',
                        'cancelled' => 'Отменено',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}