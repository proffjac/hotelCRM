<?php

namespace App\Filament\Resources\RoomResource\RelationManagers;

use App\Domains\Booking\Models\Booking;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class BookingsRelationManager extends RelationManager
{
    protected static ?string $model = Booking::class;

    protected static ?string $title = 'Бронирования';

    protected static ?string $label = 'бронирование';

    protected static ?string $pluralLabel = 'Бронирования';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('booking_number')
                    ->label('Номер')
                    ->searchable(),
                Tables\Columns\TextColumn::make('guest.full_name')
                    ->label('Гость')
                    ->searchable(),
                Tables\Columns\TextColumn::make('check_in')
                    ->label('Заезд')
                    ->date(),
                Tables\Columns\TextColumn::make('check_out')
                    ->label('Выезд')
                    ->date(),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Статус')
                    ->colors([
                        'warning' => 'pending',
                        'success' => 'confirmed',
                        'info' => 'checked_in',
                    ]),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Ожидает',
                        'confirmed' => 'Подтверждено',
                        'checked_in' => 'Заселён',
                        'checked_out' => 'Выселен',
                        'cancelled' => 'Отменено',
                    ]),
            ])
            ->headerActions([
                //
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