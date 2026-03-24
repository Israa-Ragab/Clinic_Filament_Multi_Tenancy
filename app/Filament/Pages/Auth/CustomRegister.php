<?php

namespace App\Filament\Pages\Auth;

// use Filament\Pages\Auth\Register;
use App\Models\Clinic;
use App\Models\User;
use Filament\Auth\Pages\Register;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CustomRegister extends Register
{

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getNameFormComponent()
                    ->label(' اسم المستخدم'),
                $this->getEmailFormComponent()
                    ->unique(User::class, 'email')
                    ->label('  البريد الالكتروني'),
                TextInput::make('phone')
                    ->label('رقم الهاتف')
                    ->required()
                    ->tel() 
                    ->placeholder('01xxxxxxxxx'),
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
               
            ])->statePath('data');
    }
    protected function getRedirectUrl(): string
    {
        return route('plans.index');
    }
}
