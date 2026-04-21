<?php

namespace App\Filament\Resources;

use App\Domains\Communication\Models\Communication;
use App\Filament\Resources\CommunicationResource\Pages;
use App\Filament\Resources\CommunicationResource\RelationManagers;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CommunicationResource extends Resource
{
    protected static ?string $model = Communication::class;

    protected static ?string $navigationIcon = 'heroicon-o-envelope';

    protected static ?string $navigationLabel = 'Сообщения';

    protected static ?string $modelLabel = 'Сообщение';

    protected static ?string $pluralModelLabel = 'Сообщения';

    protected static ?string $navigationGroup = 'Коммуникации';

    protected static ?string $navigationSort = 50;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Основная информация')
                    ->schema([
                        Forms\Components\Select::make('guest_id')
                            ->label('Гость')
                            ->relationship('guest', 'full_name')
                            ->searchable(),
                        Forms\Components\Select::make('booking_id')
                            ->label('Бронирование')
                            ->relationship('booking', 'booking_number')
                            ->searchable(),
                        Forms\Components\Select::make('template_id')
                            ->label('Шаблон')
                            ->relationship('template', 'name')
                            ->searchable(),
                        Forms\Components\Select::make('channel')
                            ->label('Канал')
                            ->options([
                                'email' => 'Email',
                                'sms' => 'SMS',
                                'whatsapp' => 'WhatsApp',
                                'telegram' => 'Telegram',
                            ])
                            ->required(),
                    ])->columns(2),

                Forms\Components\Section::make('Направление')
                    ->schema([
                        Forms\Components\Select::make('direction')
                            ->label('Направление')
                            ->options([
                                'inbound' => 'Входящее',
                                'outbound' => 'Исходящее',
                            ])
                            ->required(),
                        Forms\Components\Select::make('status')
                            ->label('Статус')
                            ->options([
                                'pending' => 'Ожидает',
                                'sent' => 'Отправлено',
                                'delivered' => 'Доставлено',
                                'failed' => 'Ошибка',
                                'read' => 'Прочитано',
                            ])
                            ->default('pending'),
                    ])->columns(2),

                Forms\Components\Section::make('Получатель')
                    ->schema([
                        Forms\Components\TextInput::make('recipient')
                            ->label('Получатель')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('subject')
                            ->label('Тема')
                            ->maxLength(500),
                    ])->columns(2),

                Forms\Components\Section::make('Содержание')
                    ->schema([
                        Forms\Components\Textarea::make('body')
                            ->label('Сообщение')
                            ->required()
                            ->maxLength(5000),
                    ]),

                Forms\Components\Section::make('Время')
                    ->schema([
                        Forms\Components\DateTimePicker::make('scheduled_at')
                            ->label('Запланировано'),
                        Forms\Components\DateTimePicker::make('sent_at')
                            ->label('Отправлено'),
                        Forms\Components\DateTimePicker::make('delivered_at')
                            ->label('Доставлено'),
                        Forms\Components\DateTimePicker::make('read_at')
                            ->label('Прочитано'),
                    ])->columns(2),

                Forms\Components\Section::make('Ошибка')
                    ->schema([
                        Forms\Components\Textarea::make('failure_reason')
                            ->label('Причина ошибки')
                            ->maxLength(500),
                    ])->collapsible(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\IconColumn::make('direction')
                    ->label('Напр.')
                    ->icon(fn (string $state): string => match ($state) {
                        'inbound' => 'heroicon-o-arrow-down',
                        'outbound' => 'heroicon-o-arrow-up',
                        default => 'heroicon-o-minus',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'inbound' => 'info',
                        'outbound' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\BadgeColumn::make('channel')
                    ->label('Канал')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'email' => '📧 Email',
                        'sms' => '📱 SMS',
                        'whatsapp' => '💬 WhatsApp',
                        'telegram' => '✈️ Telegram',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('recipient')
                    ->label('Получатель')
                    ->searchable()
                    ->sortable(),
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
                Tables\Columns\TextColumn::make('scheduled_at')
                    ->label('Запланировано')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('sent_at')
                    ->label('Отправлено')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
                Tables\Filters\SelectFilter::make('direction')
                    ->label('Направление')
                    ->options([
                        'inbound' => 'Входящее',
                        'outbound' => 'Исходящее',
                    ]),
                Tables\Filters\SelectFilter::make('channel')
                    ->label('Канал')
                    ->options([
                        'email' => 'Email',
                        'sms' => 'SMS',
                        'whatsapp' => 'WhatsApp',
                        'telegram' => 'Telegram',
                    ]),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Статус')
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
            'index' => Pages\ListCommunications::route('/'),
            'create' => Pages\CreateCommunication::route('/create'),
            'view' => Pages\ViewCommunication::route('/{record}'),
            'edit' => Pages\EditCommunication::route('/{record}/edit'),
        ];
    }
}