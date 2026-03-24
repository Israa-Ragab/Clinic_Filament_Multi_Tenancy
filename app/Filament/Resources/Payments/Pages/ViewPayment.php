<?php

namespace App\Filament\Resources\Payments\Pages;

use App\Filament\Resources\Payments\PaymentResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\ViewRecord;

class ViewPayment extends ViewRecord
{
    protected static string $resource = PaymentResource::class;
    
    protected function afterFill(): void
    {
    
        $appointmentId = $this->record->appointment_id;

        if ($appointmentId) {
            
            PaymentResource::updatePaymentData(
                $appointmentId, 
                fn ($key, $value) => $this->data[$key] = $value, 
                fn ($key) => $this->data[$key] ?? null
            );
        }
    }
    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
