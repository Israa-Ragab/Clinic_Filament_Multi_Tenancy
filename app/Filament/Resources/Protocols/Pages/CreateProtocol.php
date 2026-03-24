<?php

namespace App\Filament\Resources\Protocols\Pages;

use App\Filament\Resources\Protocols\ProtocolResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProtocol extends CreateRecord
{
    protected static string $resource = ProtocolResource::class;
    
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();

        if ($user->doctor) {
            $data['doctor_id'] = $user->doctor->id;
        }

        return $data;
    }

}
