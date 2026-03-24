<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Visit;

class PrescriptionsSeeder extends Seeder
{
    public function run(): void
    {
        $visit = Visit::first();

        $prescription = Prescription::create([
            'visit_id' => $visit->id,
            'doctor_id' => $visit->doctor_id,
            'notes' => 'Take medications after meals',
        ]);

        PrescriptionItem::create([
            'prescription_id' => $prescription->id,
            'medicine_name' => 'Paracetamol',
            'dosage' => '500mg',
            'duration' => '3 days',
        ]);

        PrescriptionItem::create([
            'prescription_id' => $prescription->id,
            'medicine_name' => 'Cough Syrup',
            'dosage' => '10ml',
            'duration' => '5 days',
        ]);
    }
}
