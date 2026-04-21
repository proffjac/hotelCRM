<?php

namespace App\Filament\Resources;

use App\Domains\Finance\Models\Finance;
use App\Filament\Resources\FinanceResource\Pages;
use App\Filament\Resources\FinanceResource\RelationManagers;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class FinanceResource extends Resource
{
    protected static ?string $model = Finance::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationLabel = 'Платежи';

    protected static ?string $modelLabel = 'Платёж';

    protected static ?string $pluralModelLabel = 'Платежи';

    protected static ?string $navigationGroup = 'Финансы';

    protected static ?string $navigationSort = 31;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Информация о платеже')
                    ->schema([
                        Forms\Components\Select::make('booking_id')
                            ->label('Бронирование')
                            ->relationship('booking', 'booking_number')
                            ->searchable(),
                        Forms\Components\Select::make('invoice_id')
                            ->label('Счёт')
                            ->relationship('invoice', 'invoice_number')
                            ->searchable(),
                        Forms\Components\Select::make('type')
                            ->label('Тип')
                            ->options([
                                'income' => 'Доход',
                                'expense' => 'Расход',
                            ])
                            ->required(),
                        Forms\Components\Select::make('payment_status')
                            ->label('Статус')
                            ->options([
                                'pending' => 'Ожидает',
                                'completed' => 'Завершён',
                                'refunded' => 'Возврат',
                            ])
                            ->default('pending'),
                    ])->columns(2),

                Forms\Components\Section::make('Сумма')
                    ->schema([
                        Forms\Components\TextInput::make('amount')
                            ->label('Сумма')
                            ->numeric()
                            ->prefix('₽')
                            ->required(),
                        Forms\Components\Select::make('currency')
                            ->label('Валюта')
                            ->options([
                                'RUB' => 'RUB',
                                'USD' => 'USD',
                                'EUR' => 'EUR',
                            ])
                            ->default('RUB'),
                        Forms\Components\Select::make('payment_method')
                            ->label('Метод оплаты')
                            ->options([
                                'cash' => 'Наличные',
                                'card' => 'Карта',
                                'bank_transfer' => 'Банковский перевод',
                                'online' => 'Онлайн',
                            ]),
                    ])->columns(3),

                Forms\Components\Section::make('Детали')
                    ->schema([
                        Forms\Components\TextInput::make('category')
                            ->label('Категория')
                            ->maxLength(100),
                        Forms\Components\TextInput::make('description')
                            ->label('Описание')
                            ->maxLength(500),
                        Forms\Components\TextInput::make('transaction_id')
                            ->label('ID транзакции')
                            ->maxLength(100),
                        Forms\Components\TextInput::make('reference_number')
                            ->label('Номер ссылки')
                            ->maxLength(100),
                    ])->columns(2),

                Forms\Components\Section::make('Даты')
                    ->schema([
                        Forms\Components\DatePicker::make('processed_at')
                            ->label('Дата обработки'),
                        Forms\Components\DatePicker::make('refunded_at')
                            ->label('Дата возврата'),
                        Forms\Components\Textarea::make('refund_reason')
                            ->label('Причина возврата')
                            ->maxLength(500),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('transaction_id')
                    ->label('ID транзакции')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\BadgeColumn::make('type')
                    ->label('Тип')
                    ->colors([
                        'success' => 'income',
                        'danger' => 'expense',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'income' => 'Доход',
                        'expense' => 'Расход',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Сумма')
                    ->money('RUB')
                    ->sortable(),
                Tables\Columns\TextColumn::make('category')
                    ->label('Категория'),
                Tables\Columns\TextColumn::make('description')
                    ->label('Описание')
                    ->limit(30),
                Tables\Columns\BadgeColumn::make('payment_status')
                    ->label('Статус')
                    ->colors([
                        'warning' => 'pending',
                        'success' => 'completed',
                        'danger' => 'refunded',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Ожидает',
                        'completed' => 'Завершён',
                        'refunded' => 'Возврат',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('payment_method')
                    ->label('Метод')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'cash' => 'Наличные',
                        'card' => 'Карта',
                        'bank_transfer' => 'Перевод',
                        'online' => 'Онлайн',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('processed_at')
                    ->label('Обработан')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
                Tables\Filters\SelectFilter::make('type')
                    ->label('Тип')
                    ->options([
                        'income' => 'Доход',
                        'expense' => 'Расход',
                    ]),
                Tables\Filters\SelectFilter::make('payment_status')
                    ->label('Статус')
                    ->options([
                        'pending' => 'Ожидает',
                        'completed' => 'Завершён',
                        'refunded' => 'Возврат',
                    ]),
                Tables\Filters\SelectFilter::make('payment_method')
                    ->label('Метод оплаты')
                    ->options([
                        'cash' => 'Наличные',
                        'card' => 'Карта',
                        'bank_transfer' => 'Банковский перевод',
                        'online' => 'Онлайн',
                    ]),
                Tables\Filters\Filter::make('today')
                    ->label('За сегодня')
                    ->query(fn ($query) => $query->whereDate('processed_at', today())),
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
            'index' => Pages\ListFinances::route('/'),
            'create' => Pages\CreateFinance::route('/create'),
            'view' => Pages\ViewFinance::route('/{record}'),
            'edit' => Pages\EditFinance::route('/{record}/edit'),
        ];
    }
}