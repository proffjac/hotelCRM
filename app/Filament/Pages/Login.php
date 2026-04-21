<?php

namespace App\Filament\Pages;

use Filament\Pages\Auth\Login as BaseLogin;
use Filament\Forms\Form;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Button;
use Illuminate\Support\Facades\Blade;

class Login extends BaseLogin
{
    /**
     * Get the form for the login page.
     */
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->required()
                    ->autocomplete()
                    ->autofocus()
                    ->placeholder('admin@hotelcrm.local'),
                
                TextInput::make('password')
                    ->label('Пароль')
                    ->password()
                    ->required()
                    ->placeholder('••••••••'),
                
                Checkbox::make('remember')
                    ->label('Запомнить меня'),
                
                Button::make('login')
                    ->label('Войти')
                    ->submit(),
            ]);
    }

    /**
     * Get the heading to be displayed on the login page.
     */
    public function getHeading(): string
    {
        return 'Hotel CRM';
    }

    /**
     * Get the subheading to be displayed on the login page.
     */
    public function getSubheading(): ?string
    {
        return 'Панель администрирования';
    }

    /**
     * Get the footer message to be displayed on the login page.
     */
    protected function getFooterWidgets(): array
    {
        return [];
    }
}