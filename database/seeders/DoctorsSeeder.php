<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\Service;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;


class DoctorsSeeder extends Seeder
{
    public function run(): void
    {
        $drAhmed = Doctor::create([
            'user_id' => User::where('email', 'ahmed@clinic.com')->first()->id,
            'license_number' => 'DOC001',
            'is_active' => true,
        ]);

        $drSara = Doctor::create([
            'user_id' => User::where('email', 'sara@clinic.com')->first()->id,
            'license_number' => 'DOC002',
            'is_active' => true,
        ]);

        $cardiology = Specialty::where('name_en','Cardiology')->first();
        $dentistry = Specialty::where('name_en','Dentistry')->first();
        $consultation = Service::where('name_en','Consultation')->first();
        $checkup = Service::where('name_en','Checkup')->first();

        // Dr Ahmed - Cardiology - Consultation
        DB::table('doctor_specialty_service')->insert([
            'doctor_id' => $drAhmed->id,
            'specialty_id' => $cardiology->id,
            'service_id' => $consultation->id,
            'price' => 200.00,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Dr Sara - Dentistry - Checkup
        DB::table('doctor_specialty_service')->insert([
            'doctor_id' => $drSara->id,
            'specialty_id' => $dentistry->id,
            'service_id' => $checkup->id,
            'price' => 150.00,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
