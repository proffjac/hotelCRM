<?php

namespace App\Filament\Resources;

use App\Domains\Staff\Models\Staff;
use App\Filament\Resources\StaffResource\Pages;
use App\Filament\Resources\StaffResource\RelationManagers;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class StaffResource extends Resource
{
    protected static ?string $model = Staff::class;

    protected static ?string $navigationIcon = 'heroicon-o-briefcase';

    protected static ?string $navigationLabel = 'Сотрудники';

    protected static ?string $modelLabel = 'Сотрудник';

    protected static ?string $pluralModelLabel = 'Сотрудники';

    protected static ?string $navigationGroup = 'Персонал';

    protected static ?string $navigationSort = 40;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Основная информация')
                    ->schema([
                        Forms\Components\Select::make('user_id')
                            ->label('Пользователь')
                            ->relationship('user', 'name')
                            ->searchable(),
                        Forms\Components\TextInput::make('employee_number')
                            ->label('Табельный номер')
                            ->required()
                            ->maxLength(50),
                        Forms\Components\TextInput::make('first_name')
                            ->label('Имя')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('last_name')
                            ->label('Фамилия')
                            ->required()
                            ->maxLength(255),
                    ])->columns(2),

                Forms\Components\Section::make('Должность')
                    ->schema([
                        Forms\Components\TextInput::make('department')
                            ->label('Отдел')
                            ->maxLength(100),
                        Forms\Components\TextInput::make('position')
                            ->label('Должность')
                            ->maxLength(100),
                        Forms\Components\DatePicker::make('hire_date')
                            ->label('Дата приёма'),
                    ])->columns(3),

                Forms\Components\Section::make('Оплата')
                    ->schema([
                        Forms\Components\TextInput::make('salary')
                            ->label('Оклад')
                            ->numeric()
                            ->prefix('₽'),
                        Forms\Components\Select::make('salary_currency')
                            ->label('Валюта')
                            ->options([
                                'RUB' => 'RUB',
                                'USD' => 'USD',
                                'EUR' => 'EUR',
                            ])
                            ->default('RUB'),
                    ])->columns(2),

                Forms\Components\Section::make('Статус')
                    ->schema([
                        Forms\Components\Toggle::make('is_active')
                            ->label('Активен')
                            ->default(true),
                        Forms\Components\Toggle::make('is_full_time')
                            ->label('Полная занятость')
                            ->default(true),
                        Forms\Components\DatePicker::make('termination_date')
                            ->label('Дата увольнения'),
                    ])->columns(3),

                Forms\Components\Section::make('Экстренный контакт')
                    ->schema([
                        Forms\Components\TextInput::make('emergency_contact_name')
                            ->label('Имя контакта')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('emergency_contact_phone')
                            ->label('Телефон контакта')
                            ->tel()
                            ->maxLength(50),
                        Forms\Components\TextInput::make('emergency_contact_relation')
                            ->label('Отношение')
                            ->maxLength(100),
                    ])->columns(3),

                Forms\Components\Section::make('Заметки')
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->label('Заметки')
                            ->maxLength(1000),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('employee_number')
                    ->label('Таб. №')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('full_name')
                    ->label('ФИО')
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(),
                Tables\Columns\TextColumn::make('department')
                    ->label('Отдел')
                    ->sortable(),
                Tables\Columns\TextColumn::make('position')
                    ->label('Должность')
                    ->sortable(),
                Tables\Columns\TextColumn::make('hire_date')
                    ->label('Принят')
                    ->date()
                    ->sortable(),
                Tables\Columns\BooleanColumn::make('is_full_time')
                    ->label('Штатный')
                    ->sortable(),
                Tables\Columns\BooleanColumn::make('is_active')
                    ->label('Активен')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
                Tables\Filters\SelectFilter::make('department')
                    ->label('Отдел')
                    ->options(fn () => Staff::query()->distinct()->pluck('department')->filter()),
                Tables\Filters\Filter::make('is_active')
                    ->label('Только активные')
                    ->query(fn ($query) => $query->where('is_active', true)),
                Tables\Filters\Filter::make('is_full_time')
                    ->label('Только штатные')
                    ->query(fn ($query) => $query->where('is_full_time', true)),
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
            RelationManagers\SchedulesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStaff::route('/'),
            'create' => Pages\CreateStaff::route('/create'),
            'view' => Pages\ViewStaff::route('/{record}'),
            'edit' => Pages\EditStaff::route('/{record}/edit'),
        ];
    }
}