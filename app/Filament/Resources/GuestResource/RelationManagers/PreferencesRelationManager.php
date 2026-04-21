<?php

namespace App\Filament\Resources\GuestResource\RelationManagers;

use App\Domains\Guest\Models\GuestPreference;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class PreferencesRelationManager extends RelationManager
{
    protected static ?string $model = GuestPreference::class;

    protected static ?string $title = 'Предпочтения';

    protected static ?string $label = 'предпочтение';

    protected static ?string $pluralLabel = 'Предпочтения';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('preference_type')
                    ->label('Тип')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'room' => 'Номер',
                        'food' => 'Еда',
                        'service' => 'Услуги',
                        'general' => 'Общее',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('preference_key')
                    ->label('Ключ')
                    ->searchable(),
                Tables\Columns\TextColumn::make('preference_value')
                    ->label('Значение')
                    ->searchable(),
                Tables\Columns\BooleanColumn::make('is_active')
                    ->label('Активно'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('preference_type')
                    ->options([
                        'room' => 'Номер',
                        'food' => 'Еда',
                        'service' => 'Услуги',
                        'general' => 'Общее',
                    ]),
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