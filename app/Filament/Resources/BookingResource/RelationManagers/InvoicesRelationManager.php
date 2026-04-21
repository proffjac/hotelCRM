<?php

namespace App\Filament\Resources\BookingResource\RelationManagers;

use App\Domains\Finance\Models\Invoice;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class InvoicesRelationManager extends RelationManager
{
    protected static ?string $model = Invoice::class;

    protected static ?string $title = 'Счета';

    protected static ?string $label = 'счёт';

    protected static ?string $pluralLabel = 'Счета';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('invoice_number')
                    ->label('Номер')
                    ->searchable(),
                Tables\Columns\TextColumn::make('total')
                    ->label('Сумма')
                    ->money('RUB'),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Статус')
                    ->colors([
                        'gray' => 'draft',
                        'warning' => 'issued',
                        'success' => 'paid',
                        'info' => 'overdue',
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
                Tables\Columns\TextColumn::make('issue_date')
                    ->label('Выставлен')
                    ->date(),
                Tables\Columns\TextColumn::make('due_date')
                    ->label('Срок')
                    ->date(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'draft' => 'Черновик',
                        'issued' => 'Выставлен',
                        'paid' => 'Оплачен',
                        'overdue' => 'Просрочен',
                        'cancelled' => 'Отменён',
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