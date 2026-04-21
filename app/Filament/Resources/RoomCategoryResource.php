<?php

namespace App\Filament\Resources;

use App\Domains\Room\Models\RoomCategory;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class RoomCategoryResource extends Resource
{
    protected static ?string $model = RoomCategory::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationLabel = 'Категории';

    protected static ?string $modelLabel = 'Категория';

    protected static ?string $pluralModelLabel = 'Категории номеров';

    protected static ?string $navigationGroup = 'Номера';

    protected static ?string $navigationSort = 11;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Основная информация')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Название')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('slug')
                            ->label('Slug')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Textarea::make('description')
                            ->label('Описание')
                            ->maxLength(1000),
                    ])->columns(2),

                Forms\Components\Section::make('Ценообразование')
                    ->schema([
                        Forms\Components\TextInput::make('base_price')
                            ->label('Базовая цена')
                            ->numeric()
                            ->prefix('₽')
                            ->required(),
                        Forms\Components\TextInput::make('max_occupancy')
                            ->label('Макс. вместимость')
                            ->numeric()
                            ->required(),
                        Forms\Components\TextInput::make('bed_type')
                            ->label('Тип кровати')
                            ->maxLength(50),
                        Forms\Components\TextInput::make('size')
                            ->label('Размер (м²)')
                            ->numeric(),
                    ])->columns(2),

                Forms\Components\Section::make('Настройки')
                    ->schema([
                        Forms\Components\KeyValue::make('amenities')
                            ->label('Удобства'),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Активна')
                            ->default(true),
                        Forms\Components\TextInput::make('sort_order')
                            ->label('Порядок сортировки')
                            ->numeric()
                            ->default(0),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Название')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('slug')
                    ->label('Slug')
                    ->searchable(),
                Tables\Columns\TextColumn::make('base_price')
                    ->label('Базовая цена')
                    ->money('RUB')
                    ->sortable(),
                Tables\Columns\TextColumn::make('max_occupancy')
                    ->label('Вмест.')
                    ->sortable(),
                Tables\Columns\TextColumn::make('bed_type')
                    ->label('Кровать'),
                Tables\Columns\TextColumn::make('size')
                    ->label('Размер')
                    ->suffix(' м²'),
                Tables\Columns\BooleanColumn::make('is_active')
                    ->label('Активна')
                    ->sortable(),
                Tables\Columns\TextColumn::make('rooms_count')
                    ->label('Номеров')
                    ->counts('rooms'),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
                Tables\Filters\SelectFilter::make('is_active')
                    ->label('Статус')
                    ->options([
                        '1' => 'Активна',
                        '0' => 'Неактивна',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ]);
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
            'index' => \App\Filament\Resources\RoomCategoryResource\Pages\ListRoomCategories::route('/'),
            'create' => \App\Filament\Resources\RoomCategoryResource\Pages\CreateRoomCategory::route('/create'),
            'view' => \App\Filament\Resources\RoomCategoryResource\Pages\ViewRoomCategory::route('/{record}'),
            'edit' => \App\Filament\Resources\RoomCategoryResource\Pages\EditRoomCategory::route('/{record}/edit'),
        ];
    }
}