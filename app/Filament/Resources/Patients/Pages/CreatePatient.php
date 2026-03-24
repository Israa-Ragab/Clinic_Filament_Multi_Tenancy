<?php

namespace App\Filament\Resources\Patients\Pages;

use App\Filament\Resources\Patients\PatientResource;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;

class CreatePatient extends CreateRecord
{
    protected static string $resource = PatientResource::class;

    // protected ?string $successNotificationTitle = 'Patient has been successfully added!';

    protected function getRedirectUrl(): string
    {
    
        return $this->getResource()::getUrl('index');
    }

   

    // protected function afterCreate(): void
    // {
    //     Notification::make()
    //         ->title('Patient created successfully!')
    //         ->success()
    //         ->send();
    // }
}
