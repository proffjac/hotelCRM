<?php

namespace App\Filament\Resources;

use App\Domains\Report\Models\Report;
use App\Filament\Resources\ReportResource\Pages;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ReportResource extends Resource
{
    protected static ?string $model = Report::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static ?string $navigationLabel = 'Отчёты';

    protected static ?string $modelLabel = 'Отчёт';

    protected static ?string $pluralModelLabel = 'Отчёты';

    protected static ?string $navigationGroup = 'Отчёты';

    protected static ?string $navigationSort = 60;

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
                        Forms\Components\Select::make('type')
                            ->label('Тип отчёта')
                            ->options([
                                'occupancy' => 'Загрузка',
                                'revenue' => 'Выручка',
                                'guest' => 'Гости',
                                'staff' => 'Персонал',
                                'financial' => 'Финансовый',
                                'booking' => 'Бронирования',
                                'custom' => 'Пользовательский',
                            ])
                            ->required(),
                        Forms\Components\Textarea::make('description')
                            ->label('Описание')
                            ->maxLength(500),
                    ])->columns(2),

                Forms\Components\Section::make('Генерация')
                    ->schema([
                        Forms\Components\Select::make('generated_by')
                            ->label('Кто сгенерировал')
                            ->relationship('generatedByUser', 'name'),
                        Forms\Components\DateTimePicker::make('generated_at')
                            ->label('Дата генерации'),
                        Forms\Components\Select::make('status')
                            ->label('Статус')
                            ->options([
                                'pending' => 'Ожидает',
                                'processing' => 'Обрабатывается',
                                'completed' => 'Завершён',
                                'failed' => 'Ошибка',
                            ])
                            ->default('pending'),
                        Forms\Components\Select::make('format')
                            ->label('Формат')
                            ->options([
                                'pdf' => 'PDF',
                                'excel' => 'Excel',
                                'csv' => 'CSV',
                                'html' => 'HTML',
                            ])
                            ->default('pdf'),
                    ])->columns(2),

                Forms\Components\Section::make('Планирование')
                    ->schema([
                        Forms\Components\Toggle::make('is_scheduled')
                            ->label('Запланирован')
                            ->default(false),
                        Forms\Components\DateTimePicker::make('scheduled_at')
                            ->label('Запланированное время'),
                        Forms\Components\TextInput::make('recurrence_pattern')
                            ->label('Паттерн повторения')
                            ->maxLength(100),
                        Forms\Components\KeyValue::make('recipients')
                            ->label('Получатели'),
                    ])->columns(2),

                Forms\Components\Section::make('Результат')
                    ->schema([
                        Forms\Components\KeyValue::make('parameters')
                            ->label('Параметры'),
                        Forms\Components\Textarea::make('error_message')
                            ->label('Сообщение об ошибке')
                            ->maxLength(1000),
                    ]),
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
                Tables\Columns\BadgeColumn::make('type')
                    ->label('Тип')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'occupancy' => '📊 Загрузка',
                        'revenue' => '💰 Выручка',
                        'guest' => '👤 Гости',
                        'staff' => '👥 Персонал',
                        'financial' => '💳 Финансы',
                        'booking' => '📅 Бронирования',
                        'custom' => '⚙️ Пользовательский',
                        default => $state,
                    }),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Статус')
                    ->colors([
                        'gray' => 'pending',
                        'warning' => 'processing',
                        'success' => 'completed',
                        'danger' => 'failed',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Ожидает',
                        'processing' => 'Обрабатывается',
                        'completed' => 'Завершён',
                        'failed' => 'Ошибка',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('format')
                    ->label('Формат')
                    ->formatStateUsing(fn (string $state): string => strtoupper($state)),
                Tables\Columns\IconColumn::make('is_scheduled')
                    ->label('Запл.')
                    ->boolean(),
                Tables\Columns\TextColumn::make('generatedByUser.name')
                    ->label('Кто создал')
                    ->sortable(),
                Tables\Columns\TextColumn::make('generated_at')
                    ->label('Создан')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
                Tables\Filters\SelectFilter::make('type')
                    ->label('Тип отчёта')
                    ->options([
                        'occupancy' => 'Загрузка',
                        'revenue' => 'Выручка',
                        'guest' => 'Гости',
                        'staff' => 'Персонал',
                        'financial' => 'Финансовый',
                        'booking' => 'Бронирования',
                        'custom' => 'Пользовательский',
                    ]),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Статус')
                    ->options([
                        'pending' => 'Ожидает',
                        'processing' => 'Обрабатывается',
                        'completed' => 'Завершён',
                        'failed' => 'Ошибка',
                    ]),
                Tables\Filters\Filter::make('scheduled')
                    ->label('Запланированные')
                    ->query(fn ($query) => $query->where('is_scheduled', true)),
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
            'index' => Pages\ListReports::route('/'),
            'create' => Pages\CreateReport::route('/create'),
            'view' => Pages\ViewReport::route('/{record}'),
            'edit' => Pages\EditReport::route('/{record}/edit'),
        ];
    }
}