<?php

namespace App\Filament\Resources;

use App\Domains\Guest\Models\Guest;
use App\Filament\Resources\GuestResource\Pages;
use App\Filament\Resources\GuestResource\RelationManagers;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class GuestResource extends Resource
{
    protected static ?string $model = Guest::class;

    protected static ?string $navigationIcon = 'heroicon-o-user';

    protected static ?string $navigationLabel = 'Гости';

    protected static ?string $modelLabel = 'Гость';

    protected static ?string $pluralModelLabel = 'Гости';

    protected static ?string $navigationGroup = 'Гости';

    protected static ?string $navigationSort = 20;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Персональная информация')
                    ->schema([
                        Forms\Components\TextInput::make('first_name')
                            ->label('Имя')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('last_name')
                            ->label('Фамилия')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('phone')
                            ->label('Телефон')
                            ->tel()
                            ->required()
                            ->maxLength(255),
                    ])->columns(2),

                Forms\Components\Section::make('Дополнительная информация')
                    ->schema([
                        Forms\Components\DatePicker::make('date_of_birth')
                            ->label('Дата рождения'),
                        Forms\Components\Select::make('gender')
                            ->label('Пол')
                            ->options([
                                'male' => 'Мужской',
                                'female' => 'Женский',
                                'other' => 'Другой',
                            ]),
                        Forms\Components\TextInput::make('nationality')
                            ->label('Национальность')
                            ->maxLength(100),
                    ])->columns(3),

                Forms\Components\Section::make('Документы')
                    ->schema([
                        Forms\Components\TextInput::make('passport_number')
                            ->label('Номер паспорта')
                            ->maxLength(50),
                        Forms\Components\DatePicker::make('passport_expiry_date')
                            ->label('Срок действия паспорта'),
                        Forms\Components\TextInput::make('passport_issuing_country')
                            ->label('Страна выдачи')
                            ->maxLength(100),
                    ])->columns(3),

                Forms\Components\Section::make('Адрес')
                    ->schema([
                        Forms\Components\Textarea::make('address')
                            ->label('Адрес')
                            ->maxLength(500),
                        Forms\Components\TextInput::make('city')
                            ->label('Город')
                            ->maxLength(100),
                        Forms\Components\TextInput::make('country')
                            ->label('Страна')
                            ->maxLength(100),
                        Forms\Components\TextInput::make('postal_code')
                            ->label('Почтовый индекс')
                            ->maxLength(20),
                    ])->columns(2),

                Forms\Components\Section::make('Программа лояльности')
                    ->schema([
                        Forms\Components\Select::make('loyalty_level')
                            ->label('Уровень')
                            ->options([
                                'bronze' => 'Bronze',
                                'silver' => 'Silver',
                                'gold' => 'Gold',
                                'platinum' => 'Platinum',
                            ]),
                        Forms\Components\TextInput::make('loyalty_points')
                            ->label('Баллы')
                            ->numeric()
                            ->default(0),
                        Forms\Components\Toggle::make('vip_status')
                            ->label('VIP статус'),
                    ])->columns(3),

                Forms\Components\Section::make('Статус')
                    ->schema([
                        Forms\Components\Select::make('preferred_language')
                            ->label('Предпочтительный язык')
                            ->options([
                                'ru' => 'Русский',
                                'en' => 'English',
                                'de' => 'Deutsch',
                                'fr' => 'Français',
                            ]),
                        Forms\Components\Toggle::make('is_blacklisted')
                            ->label('В чёрном списке'),
                        Forms\Components\Textarea::make('blacklist_reason')
                            ->label('Причина блокировки')
                            ->maxLength(500),
                        Forms\Components\Textarea::make('notes')
                            ->label('Заметки')
                            ->maxLength(1000),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('full_name')
                    ->label('ФИО')
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(),
                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('phone')
                    ->label('Телефон')
                    ->searchable(),
                Tables\Columns\TextColumn::make('loyalty_level')
                    ->label('Уровень')
                    ->sortable()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'bronze' => '🥉 Bronze',
                        'silver' => '🥈 Silver',
                        'gold' => '🥇 Gold',
                        'platinum' => '💎 Platinum',
                        default => '-',
                    }),
                Tables\Columns\TextColumn::make('total_stays')
                    ->label('Всего заездов')
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_spent')
                    ->label('Потрачено')
                    ->money('RUB')
                    ->sortable(),
                Tables\Columns\IconColumn::make('vip_status')
                    ->label('VIP')
                    ->boolean(),
                Tables\Columns\IconColumn::make('is_blacklisted')
                    ->label('ЧС')
                    ->boolean()
                    ->colors([
                        'danger',
                    ]),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Создан')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
                Tables\Filters\SelectFilter::make('loyalty_level')
                    ->label('Уровень лояльности')
                    ->options([
                        'bronze' => 'Bronze',
                        'silver' => 'Silver',
                        'gold' => 'Gold',
                        'platinum' => 'Platinum',
                    ]),
                Tables\Filters\Filter::make('vip')
                    ->label('VIP гости')
                    ->query(fn ($query) => $query->where('vip_status', true)),
                Tables\Filters\Filter::make('blacklisted')
                    ->label('В чёрном списке')
                    ->query(fn ($query) => $query->where('is_blacklisted', true)),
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
            RelationManagers\BookingsRelationManager::class,
            RelationManagers\PreferencesRelationManager::class,
            RelationManagers\AllergiesRelationManager::class,
            RelationManagers\CommunicationsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGuests::route('/'),
            'create' => Pages\CreateGuest::route('/create'),
            'view' => Pages\ViewGuest::route('/{record}'),
            'edit' => Pages\EditGuest::route('/{record}/edit'),
        ];
    }
}