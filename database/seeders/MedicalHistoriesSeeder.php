<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MedicalHistory;
use App\Models\Visit;


class MedicalHistoriesSeeder extends Seeder
{
    public function run(): void
    {
        $visit = Visit::first();

        MedicalHistory::create([
            'visit_id' => $visit->id,
            'patient_id' => $visit->patient_id,
            'doctor_id' => $visit->doctor_id,
            'complaint' => 'Headache and mild fever',
            'diagnosis' => 'Flu',
            'notes' => 'Patient needs rest and hydration',
        ]);
    }
}
