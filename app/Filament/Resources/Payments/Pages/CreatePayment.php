<?php

namespace App\Filament\Resources\Payments\Pages;

use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Appointment;
use Filament\Resources\Pages\CreateRecord;

class CreatePayment extends CreateRecord
{
    protected static string $resource = PaymentResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();
        if (isset($data['appointment_id']) && isset($data['amount'])) {
            $appointment = Appointment::with('services')->find($data['appointment_id']);
            
            if ($appointment) {
                $totalAmount = $appointment->services->sum('price');
                $paidAmount = (float) $data['amount'];

                if ($paidAmount >= $totalAmount && $totalAmount > 0) {
                    $data['status'] = 'paid';
                } else {
                    $data['status'] = 'partial';
                }
            }
        }
        
        return $data;
    }

    protected function afterFill(): void
    {
        $appointmentId = request()->query('appointment_id');

        if ($appointmentId) {
            PaymentResource::updatePaymentData(
                $appointmentId, 
                fn ($key, $value) => $this->data[$key] = $value, 
                fn ($key) => $this->data[$key] ?? null         
            );
        }
    }
}
