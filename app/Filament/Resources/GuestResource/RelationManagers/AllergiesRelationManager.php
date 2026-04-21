<?php

namespace App\Filament\Resources\GuestResource\RelationManagers;

use App\Domains\Guest\Models\GuestAllergy;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class AllergiesRelationManager extends RelationManager
{
    protected static ?string $model = GuestAllergy::class;

    protected static ?string $title = 'Аллергии';

    protected static ?string $label = 'аллергия';

    protected static ?string $pluralLabel = 'Аллергии';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('allergy_name')
                    ->label('Аллерген')
                    ->searchable(),
                Tables\Columns\BadgeColumn::make('severity')
                    ->label('Тяжесть')
                    ->colors([
                        'success' => 'mild',
                        'warning' => 'moderate',
                        'danger' => 'severe',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'mild' => 'Лёгкая',
                        'moderate' => 'Умеренная',
                        'severe' => 'Тяжёлая',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('description')
                    ->label('Описание')
                    ->limit(50),
                Tables\Columns\BooleanColumn::make('is_verified')
                    ->label('Подтверждена'),
                Tables\Columns\BooleanColumn::make('is_active')
                    ->label('Активна'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('severity')
                    ->options([
                        'mild' => 'Лёгкая',
                        'moderate' => 'Умеренная',
                        'severe' => 'Тяжёлая',
                    ]),
                Tables\Filters\Filter::make('verified')
                    ->label('Подтверждённые')
                    ->query(fn ($query) => $query->where('is_verified', true)),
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