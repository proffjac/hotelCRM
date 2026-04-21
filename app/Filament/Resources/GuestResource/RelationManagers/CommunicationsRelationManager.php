<?php

namespace App\Filament\Resources\GuestResource\RelationManagers;

use App\Domains\Communication\Models\Communication;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class CommunicationsRelationManager extends RelationManager
{
    protected static ?string $model = Communication::class;

    protected static ?string $title = 'Сообщения';

    protected static ?string $label = 'сообщение';

    protected static ?string $pluralLabel = 'Сообщения';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\BadgeColumn::make('channel')
                    ->label('Канал')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'email' => '📧 Email',
                        'sms' => '📱 SMS',
                        'whatsapp' => '💬 WhatsApp',
                        'telegram' => '✈️ Telegram',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('subject')
                    ->label('Тема')
                    ->searchable()
                    ->limit(40),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Статус')
                    ->colors([
                        'gray' => 'pending',
                        'warning' => 'sent',
                        'success' => 'delivered',
                        'danger' => 'failed',
                        'info' => 'read',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Ожидает',
                        'sent' => 'Отправлено',
                        'delivered' => 'Доставлено',
                        'failed' => 'Ошибка',
                        'read' => 'Прочитано',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('sent_at')
                    ->label('Отправлено')
                    ->dateTime(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('channel')
                    ->options([
                        'email' => 'Email',
                        'sms' => 'SMS',
                        'whatsapp' => 'WhatsApp',
                        'telegram' => 'Telegram',
                    ]),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Ожидает',
                        'sent' => 'Отправлено',
                        'delivered' => 'Доставлено',
                        'failed' => 'Ошибка',
                        'read' => 'Прочитано',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}