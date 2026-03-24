<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Seeder;

class PaymentsSeeder extends Seeder
{
    public function run(): void
    {
        $appointment = Appointment::first();
        if (!$appointment) {
            dd('No appointments found!');
        }

        $services = $appointment->services; 
        $patient = $appointment->patient_id;
        $user = User::first();

        if ($services->count() >= 2) {
            Payment::create([
                'appointment_id' => $appointment->id,
                'service_id' => $services[0]->id,
                'patient_id' => $patient,
                'created_by'     => $user->id,
                'amount' => 100.00,
                'payment_date' => now(),
                'payment_method' => 'cash',
                'status' => 'partial',
                'notes' => 'Partial payment for consultation',
            ]);

            Payment::create([
                'appointment_id' => $appointment->id,
                'service_id' => $services[1]->id,
                'patient_id' => $patient,
                'created_by'     => $user->id,
                'amount' => 150.00,
                'payment_date' => now(),
                'payment_method' => 'card',
                'status' => 'paid',
                'notes' => 'Full payment for checkup',
            ]);
        } else {
            dd('Appointment does not have enough services!');
        }

    }
}
