<?php

namespace App\Filament\Resources\RoomResource\RelationManagers;

use App\Domains\Room\Models\RoomImage;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ImagesRelationManager extends RelationManager
{
    protected static ?string $model = RoomImage::class;

    protected static ?string $title = 'Изображения';

    protected static ?string $label = 'изображение';

    protected static ?string $pluralLabel = 'Изображения';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('url')
                    ->label('Изображение'),
                Tables\Columns\TextColumn::make('caption')
                    ->label('Подпись')
                    ->searchable(),
                Tables\Columns\IconColumn::make('is_primary')
                    ->label('Основное')
                    ->boolean(),
                Tables\Columns\TextColumn::make('order')
                    ->label('Порядок')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\Filter::make('primary')
                    ->label('Только основные')
                    ->query(fn ($query) => $query->where('is_primary', true)),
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