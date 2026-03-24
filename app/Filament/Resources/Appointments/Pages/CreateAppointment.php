<?php

namespace App\Filament\Resources\Appointments\Pages;

use App\Filament\Resources\Appointments\AppointmentResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAppointment extends CreateRecord
{
    protected static string $resource = AppointmentResource::class;
    
    protected function mutateFormDataBeforeFill(array $data): array
    {
        
        if (request()->has('patient_id')) {
            $data['patient_id'] = request()->query('patient_id');
        }

        return $data;
    }
}
