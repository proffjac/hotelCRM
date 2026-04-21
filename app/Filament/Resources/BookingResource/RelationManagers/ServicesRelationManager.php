<?php

namespace App\Filament\Resources\BookingResource\RelationManagers;

use App\Domains\Booking\Models\BookingService;
use App\Domains\Booking\Models\Service;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ServicesRelationManager extends RelationManager
{
    protected static ?string $model = BookingService::class;

    protected static ?string $title = 'Услуги';

    protected static ?string $label = 'услуга';

    protected static ?string $pluralLabel = 'Услуги';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('service.name')
                    ->label('Услуга')
                    ->searchable(),
                Tables\Columns\TextColumn::make('quantity')
                    ->label('Кол-во'),
                Tables\Columns\TextColumn::make('price')
                    ->label('Цена')
                    ->money('RUB'),
                Tables\Columns\TextColumn::make('notes')
                    ->label('Заметки')
                    ->limit(30),
            ])
            ->filters([
                //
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