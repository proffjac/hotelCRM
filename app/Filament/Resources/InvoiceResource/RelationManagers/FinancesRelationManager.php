<?php

namespace App\Filament\Resources\InvoiceResource\RelationManagers;

use App\Domains\Finance\Models\Finance;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class FinancesRelationManager extends RelationManager
{
    protected static ?string $model = Finance::class;

    protected static ?string $title = 'Платежи';

    protected static ?string $label = 'платёж';

    protected static ?string $pluralLabel = 'Платежи';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('transaction_id')
                    ->label('ID транзакции')
                    ->searchable(),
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
                    ->money('RUB'),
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
                Tables\Columns\TextColumn::make('processed_at')
                    ->label('Обработан')
                    ->dateTime(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'income' => 'Доход',
                        'expense' => 'Расход',
                    ]),
                Tables\Filters\SelectFilter::make('payment_status')
                    ->options([
                        'pending' => 'Ожидает',
                        'completed' => 'Завершён',
                        'refunded' => 'Возврат',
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