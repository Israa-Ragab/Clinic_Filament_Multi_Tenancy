<?php

namespace App\Filament\Resources\Payments\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class PaymentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('appointment_id')
                    ->required()
                    ->numeric(),
                TextInput::make('service_id')
                    ->numeric(),
                TextInput::make('patient_id')
                    ->required()
                    ->numeric(),
                TextInput::make('nurse_id')
                    ->required()
                    ->numeric(),
                TextInput::make('amount')
                    ->required()
                    ->numeric(),
                DateTimePicker::make('payment_date')
                    ->required(),
                TextInput::make('payment_method'),
                TextInput::make('status')
                    ->required()
                    ->default('pending'),
                Textarea::make('notes')
                    ->columnSpanFull(),
            ]);
    }
}
