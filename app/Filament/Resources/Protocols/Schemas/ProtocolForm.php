<?php

namespace App\Filament\Resources\Protocols\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class ProtocolForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                Textarea::make('description')
                    ->columnSpanFull(),
                TextInput::make('clinic_id')
                    ->numeric(),
                TextInput::make('created_by')
                    ->numeric(),
            ]);
    }
}
