<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\Specialty;
use App\Models\Service;
use App\Models\Nurse;

class AppointmentsSeeder extends Seeder
{
    public function run(): void
    {
        $patient = Patient::first();
        $doctor = Doctor::first();
        $specialty = Specialty::first();
        $service1 = Service::where('name_en','Consultation')->first();
        $service2 = Service::where('name_en','Checkup')->first();
        $nurse = Nurse::first();

        $appointment = Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'specialty_id' => $specialty->id,
            'appointment_date' => now()->addDay(),
            'appointment_time' => now()->format('H:i'),
            'created_by' => $nurse->id,
            'status' => 'scheduled',
        ]);

        // خدمات متعددة للحجز
        AppointmentService::create([
            'appointment_id' => $appointment->id,
            'service_id' => $service1->id,
            'price' => 200.00,
            'status' => 'pending',
        ]);

        AppointmentService::create([
            'appointment_id' => $appointment->id,
            'service_id' => $service2->id,
            'price' => 150.00,
            'status' => 'pending',
        ]);
    }
}
