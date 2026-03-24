<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Patient;
use App\Models\Nurse;

class PatientsSeeder extends Seeder
{
    public function run(): void
    {
        $nurse = Nurse::first();

        Patient::create([
            'full_name' => 'Ali Hassan',
            'national_id' => '12345678901234',
            'phone' => '01012345678',
            'gender' => 'male',
            'birth_date' => '1990-01-01',
            'created_by' => $nurse->id,
        ]);

        Patient::create([
            'full_name' => 'Sara Ali',
            'national_id' => '12345678901235',
            'phone' => '01087654321',
            'gender' => 'female',
            'birth_date' => '1992-05-10',
            'created_by' => $nurse->id,
        ]);
    }
}
