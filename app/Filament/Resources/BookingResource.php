<?php

namespace App\Filament\Resources;

use App\Domains\Booking\Models\Booking;
use App\Filament\Resources\BookingResource\Pages;
use App\Filament\Resources\BookingResource\RelationManagers;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class BookingResource extends Resource
{
    protected static ?string $model = Booking::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar';

    protected static ?string $navigationLabel = 'Бронирования';

    protected static ?string $modelLabel = 'Бронирование';

    protected static ?string $pluralModelLabel = 'Бронирования';

    protected static ?string $navigationGroup = 'Бронирования';

    protected static ?string $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Информация о бронировании')
                    ->schema([
                        Forms\Components\Select::make('guest_id')
                            ->label('Гость')
                            ->relationship('guest', 'full_name')
                            ->searchable()
                            ->required(),
                        Forms\Components\Select::make('room_id')
                            ->label('Номер')
                            ->relationship('room', 'room_number')
                            ->searchable()
                            ->required(),
                        Forms\Components\Select::make('status')
                            ->label('Статус')
                            ->options([
                                'pending' => 'Ожидает',
                                'confirmed' => 'Подтверждено',
                                'checked_in' => 'Заселён',
                                'checked_out' => 'Выселен',
                                'cancelled' => 'Отменено',
                            ])
                            ->default('pending'),
                        Forms\Components\Select::make('booking_type')
                            ->label('Тип бронирования')
                            ->options([
                                'direct' => 'Прямое',
                                'agency' => 'Агентство',
                                'corporate' => 'Корпоративное',
                                'phone' => 'По телефону',
                            ]),
                    ])->columns(2),

                Forms\Components\Section::make('Даты пребывания')
                    ->schema([
                        Forms\Components\DatePicker::make('check_in')
                            ->label('Дата заезда')
                            ->required(),
                        Forms\Components\DatePicker::make('check_out')
                            ->label('Дата выезда')
                            ->required(),
                    ])->columns(2),

                Forms\Components\Section::make('Гости')
                    ->schema([
                        Forms\Components\TextInput::make('adults')
                            ->label('Взрослых')
                            ->numeric()
                            ->default(1)
                            ->required(),
                        Forms\Components\TextInput::make('children')
                            ->label('Детей')
                            ->numeric()
                            ->default(0),
                        Forms\Components\TextInput::make('infants')
                            ->label('Младенцев')
                            ->numeric()
                            ->default(0),
                    ])->columns(3),

                Forms\Components\Section::make('Источник бронирования')
                    ->schema([
                        Forms\Components\TextInput::make('source')
                            ->label('Источник')
                            ->maxLength(100),
                        Forms\Components\TextInput::make('agency_name')
                            ->label('Название агентства')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('corporate_id')
                            ->label('Корпоративный ID')
                            ->maxLength(100),
                    ])->columns(3),

                Forms\Components\Section::make('Финансы')
                    ->schema([
                        Forms\Components\TextInput::make('total_amount')
                            ->label('Общая сумма')
                            ->numeric()
                            ->prefix('₽'),
                        Forms\Components\TextInput::make('discount_amount')
                            ->label('Скидка')
                            ->numeric()
                            ->prefix('₽'),
                        Forms\Components\TextInput::make('tax_amount')
                            ->label('Налог')
                            ->numeric()
                            ->prefix('₽'),
                        Forms\Components\TextInput::make('paid_amount')
                            ->label('Оплачено')
                            ->numeric()
                            ->prefix('₽'),
                    ])->columns(2),

                Forms\Components\Section::make('Дополнительно')
                    ->schema([
                        Forms\Components\Textarea::make('special_requests')
                            ->label('Особые пожелания')
                            ->maxLength(1000),
                        Forms\Components\Textarea::make('internal_notes')
                            ->label('Внутренние заметки')
                            ->maxLength(1000),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('booking_number')
                    ->label('Номер')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('guest.full_name')
                    ->label('Гость')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('room.room_number')
                    ->label('Номер')
                    ->sortable(),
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
                Tables\Columns\TextColumn::make('check_in')
                    ->label('Заезд')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('check_out')
                    ->label('Выезд')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('nights')
                    ->label('Ночей')
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_guests')
                    ->label('Гостей')
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_amount')
                    ->label('Сумма')
                    ->money('RUB')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_fully_paid')
                    ->label('Оплачено')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Статус')
                    ->options([
                        'pending' => 'Ожидает',
                        'confirmed' => 'Подтверждено',
                        'checked_in' => 'Заселён',
                        'checked_out' => 'Выселен',
                        'cancelled' => 'Отменено',
                    ]),
                Tables\Filters\SelectFilter::make('booking_type')
                    ->label('Тип')
                    ->options([
                        'direct' => 'Прямое',
                        'agency' => 'Агентство',
                        'corporate' => 'Корпоративное',
                        'phone' => 'По телефону',
                    ]),
                Tables\Filters\Filter::make('today_checkin')
                    ->label('Заезд сегодня')
                    ->query(fn ($query) => $query->whereDate('check_in', today())),
                Tables\Filters\Filter::make('today_checkout')
                    ->label('Выезд сегодня')
                    ->query(fn ($query) => $query->whereDate('check_out', today())),
                Tables\Filters\Filter::make('not_paid')
                    ->label('Не оплачено')
                    ->query(fn ($query) => $query->whereColumn('paid_amount', '<', 'total_amount')),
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
            RelationManagers\ServicesRelationManager::class,
            RelationManagers\InvoicesRelationManager::class,
            RelationManagers\StatusHistoryRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBookings::route('/'),
            'create' => Pages\CreateBooking::route('/create'),
            'view' => Pages\ViewBooking::route('/{record}'),
            'edit' => Pages\EditBooking::route('/{record}/edit'),
        ];
    }
}