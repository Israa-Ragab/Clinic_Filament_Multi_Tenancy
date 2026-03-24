<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Visit;
use App\Models\Appointment;
use App\Models\Nurse;
use App\Models\Doctor;

class VisitsSeeder extends Seeder
{
    public function run(): void
    {
        $appointment = Appointment::first();
        $nurse = Nurse::first();
        $doctor = Doctor::first();

        Visit::create([
            'appointment_id' => $appointment->id,
            'patient_id' => $appointment->patient_id,
            'doctor_id' => $doctor->id,
            'nurse_id' => $nurse->id,
            'check_in_time' => now(),
            'status' => 'in_room',
        ]);
    }
}
