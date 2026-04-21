<?php

namespace App\Filament\Resources;

use App\Domains\Finance\Models\Invoice;
use App\Filament\Resources\InvoiceResource\Pages;
use App\Filament\Resources\InvoiceResource\RelationManagers;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationLabel = 'Счета';

    protected static ?string $modelLabel = 'Счёт';

    protected static ?string $pluralModelLabel = 'Счета';

    protected static ?string $navigationGroup = 'Финансы';

    protected static ?string $navigationSort = 30;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Информация о счёте')
                    ->schema([
                        Forms\Components\Select::make('booking_id')
                            ->label('Бронирование')
                            ->relationship('booking', 'booking_number')
                            ->searchable(),
                        Forms\Components\TextInput::make('invoice_number')
                            ->label('Номер счёта')
                            ->required()
                            ->maxLength(50),
                        Forms\Components\Select::make('status')
                            ->label('Статус')
                            ->options([
                                'draft' => 'Черновик',
                                'issued' => 'Выставлен',
                                'paid' => 'Оплачен',
                                'overdue' => 'Просрочен',
                                'cancelled' => 'Отменён',
                            ])
                            ->default('draft'),
                        Forms\Components\Select::make('currency')
                            ->label('Валюта')
                            ->options([
                                'RUB' => 'RUB',
                                'USD' => 'USD',
                                'EUR' => 'EUR',
                            ])
                            ->default('RUB'),
                    ])->columns(2),

                Forms\Components\Section::make('Даты')
                    ->schema([
                        Forms\Components\DatePicker::make('issue_date')
                            ->label('Дата выставления'),
                        Forms\Components\DatePicker::make('due_date')
                            ->label('Срок оплаты'),
                        Forms\Components\DatePicker::make('paid_date')
                            ->label('Дата оплаты'),
                    ])->columns(3),

                Forms\Components\Section::make('Суммы')
                    ->schema([
                        Forms\Components\TextInput::make('subtotal')
                            ->label('Подытог')
                            ->numeric()
                            ->prefix('₽'),
                        Forms\Components\TextInput::make('tax_amount')
                            ->label('Налог')
                            ->numeric()
                            ->prefix('₽'),
                        Forms\Components\TextInput::make('discount_amount')
                            ->label('Скидка')
                            ->numeric()
                            ->prefix('₽'),
                        Forms\Components\TextInput::make('total')
                            ->label('Итого')
                            ->numeric()
                            ->prefix('₽')
                            ->required(),
                    ])->columns(2),

                Forms\Components\Section::make('Дополнительно')
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->label('Заметки')
                            ->maxLength(500),
                        Forms\Components\Textarea::make('terms')
                            ->label('Условия')
                            ->maxLength(1000),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('invoice_number')
                    ->label('Номер')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('booking.booking_number')
                    ->label('Бронирование')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Статус')
                    ->colors([
                        'gray' => 'draft',
                        'warning' => 'issued',
                        'info' => 'overdue',
                        'success' => 'paid',
                        'danger' => 'cancelled',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'draft' => 'Черновик',
                        'issued' => 'Выставлен',
                        'paid' => 'Оплачен',
                        'overdue' => 'Просрочен',
                        'cancelled' => 'Отменён',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('total')
                    ->label('Сумма')
                    ->money('RUB')
                    ->sortable(),
                Tables\Columns\TextColumn::make('issue_date')
                    ->label('Выставлен')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('due_date')
                    ->label('Срок')
                    ->date()
                    ->sortable(),
                Tables\Columns\IconColumn::make('isOverdue')
                    ->label('Просрочен')
                    ->boolean()
                    ->trueColor('danger'),
                Tables\Columns\TextColumn::make('paid_date')
                    ->label('Оплачен')
                    ->date()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Статус')
                    ->options([
                        'draft' => 'Черновик',
                        'issued' => 'Выставлен',
                        'paid' => 'Оплачен',
                        'overdue' => 'Просрочен',
                        'cancelled' => 'Отменён',
                    ]),
                Tables\Filters\Filter::make('overdue')
                    ->label('Просроченные')
                    ->query(fn ($query) => $query->overdue()),
                Tables\Filters\Filter::make('unpaid')
                    ->label('Неоплаченные')
                    ->query(fn ($query) => $query->where('status', '!=', 'paid')),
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
            RelationManagers\ItemsRelationManager::class,
            RelationManagers\FinancesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInvoices::route('/'),
            'create' => Pages\CreateInvoice::route('/create'),
            'view' => Pages\ViewInvoice::route('/{record}'),
            'edit' => Pages\EditInvoice::route('/{record}/edit'),
        ];
    }
}