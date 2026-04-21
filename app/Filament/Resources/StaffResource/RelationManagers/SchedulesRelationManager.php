<?php

namespace App\Filament\Resources\StaffResource\RelationManagers;

use App\Domains\Staff\Models\StaffSchedule;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class SchedulesRelationManager extends RelationManager
{
    protected static ?string $model = StaffSchedule::class;

    protected static ?string $title = 'График работы';

    protected static ?string $label = 'смена';

    protected static ?string $pluralLabel = 'График работы';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('shift_date')
                    ->label('Дата')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('start_time')
                    ->label('Начало')
                    ->time(),
                Tables\Columns\TextColumn::make('end_time')
                    ->label('Конец')
                    ->time(),
                Tables\Columns\TextColumn::make('notes')
                    ->label('Заметки')
                    ->limit(30),
            ])
            ->filters([
                Tables\Filters\Filter::make('upcoming')
                    ->label('Предстоящие')
                    ->query(fn ($query) => $query->where('shift_date', '>=', now()->toDateString())),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}