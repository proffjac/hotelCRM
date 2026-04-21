<?php

namespace App\Filament\Resources\InvoiceResource\RelationManagers;

use App\Domains\Finance\Models\InvoiceItem;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ItemsRelationManager extends RelationManager
{
    protected static ?string $model = InvoiceItem::class;

    protected static ?string $title = 'Позиции';

    protected static ?string $label = 'позиция';

    protected static ?string $pluralLabel = 'Позиции счёта';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('description')
                    ->label('Описание')
                    ->searchable(),
                Tables\Columns\TextColumn::make('quantity')
                    ->label('Кол-во'),
                Tables\Columns\TextColumn::make('unit_price')
                    ->label('Цена за ед.')
                    ->money('RUB'),
                Tables\Columns\TextColumn::make('total')
                    ->label('Итого')
                    ->money('RUB'),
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