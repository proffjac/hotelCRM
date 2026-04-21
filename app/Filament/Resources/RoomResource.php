<?php

namespace App\Filament\Resources;

use App\Domains\Booking\Models\Booking;
use App\Domains\Room\Models\Room;
use App\Filament\Resources\RoomResource\Pages;
use App\Filament\Resources\RoomResource\RelationManagers;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class RoomResource extends Resource
{
    protected static ?string $model = Room::class;

    protected static ?string $navigationIcon = 'heroicon-o-home';

    protected static ?string $navigationLabel = 'Номера';

    protected static ?string $modelLabel = 'Номер';

    protected static ?string $pluralModelLabel = 'Номера';

    protected static ?string $navigationGroup = 'Номера';

    protected static ?string $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Основная информация')
                    ->schema([
                        Forms\Components\Select::make('category_id')
                            ->label('Категория')
                            ->relationship('category', 'name')
                            ->required(),
                        Forms\Components\TextInput::make('room_number')
                            ->label('Номер комнаты')
                            ->required()
                            ->maxLength(10),
                        Forms\Components\TextInput::make('floor')
                            ->label('Этаж')
                            ->numeric()
                            ->required(),
                        Forms\Components\Select::make('status')
                            ->label('Статус')
                            ->options([
                                'available' => 'Доступен',
                                'occupied' => 'Занят',
                                'maintenance' => 'На обслуживании',
                                'cleaning' => 'Уборка',
                            ])
                            ->default('available'),
                    ])->columns(2),

                Forms\Components\Section::make('Вместимость')
                    ->schema([
                        Forms\Components\TextInput::make('capacity')
                            ->label('Вместимость (человек)')
                            ->numeric()
                            ->required(),
                        Forms\Components\TextInput::make('size')
                            ->label('Размер (м²)')
                            ->numeric(),
                    ])->columns(2),

                Forms\Components\Section::make('Характеристики')
                    ->schema([
                        Forms\Components\TextInput::make('view_type')
                            ->label('Вид из окна')
                            ->maxLength(50),
                        Forms\Components\Toggle::make('is_smoking_allowed')
                            ->label('Разрешено курение'),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Активен')
                            ->default(true),
                    ])->columns(2),

                Forms\Components\Section::make('Описание')
                    ->schema([
                        Forms\Components\Textarea::make('description')
                            ->label('Описание')
                            ->maxLength(1000),
                        Forms\Components\KeyValue::make('amenities')
                            ->label('Удобства'),
                        Forms\Components\KeyValue::make('features')
                            ->label('Особенности'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('room_number')
                    ->label('Номер')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('category.name')
                    ->label('Категория')
                    ->sortable(),
                Tables\Columns\TextColumn::make('floor')
                    ->label('Этаж')
                    ->sortable(),
                Tables\Columns\TextColumn::make('capacity')
                    ->label('Вмест.')
                    ->sortable(),
                Tables\Columns\TextColumn::make('size')
                    ->label('Размер')
                    ->suffix(' м²'),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Статус')
                    ->colors([
                        'success' => 'available',
                        'warning' => 'occupied',
                        'danger' => 'maintenance',
                        'info' => 'cleaning',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'available' => 'Доступен',
                        'occupied' => 'Занят',
                        'maintenance' => 'Обслуживание',
                        'cleaning' => 'Уборка',
                        default => $state,
                    }),
                Tables\Columns\IconColumn::make('is_smoking_allowed')
                    ->label('Курение')
                    ->boolean(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Активен')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Статус')
                    ->options([
                        'available' => 'Доступен',
                        'occupied' => 'Занят',
                        'maintenance' => 'На обслуживании',
                        'cleaning' => 'Уборка',
                    ]),
                Tables\Filters\SelectFilter::make('category_id')
                    ->label('Категория')
                    ->relationship('category', 'name'),
                Tables\Filters\Filter::make('is_available')
                    ->label('Доступные')
                    ->query(fn ($query) => $query->where('status', 'available')),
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
            RelationManagers\BookingsRelationManager::class,
            RelationManagers\MaintenanceRelationManager::class,
            RelationManagers\ImagesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRooms::route('/'),
            'create' => Pages\CreateRoom::route('/create'),
            'view' => Pages\ViewRoom::route('/{record}'),
            'edit' => Pages\EditRoom::route('/{record}/edit'),
        ];
    }
}