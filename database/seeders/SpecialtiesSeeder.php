<?php

namespace Database\Seeders;

use App\Models\Specialty;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SpecialtiesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        Specialty::create(['name_en' => 'Cardiology', 'name_ar'=>'امراض القلب', 'description' => 'Heart specialist']);
        Specialty::create(['name_en' => 'Dentistry', 'name_ar'=>'الاسنان','description' => 'Teeth specialist']);
        Specialty::create(['name_en' => 'Dermatology','name_ar'=>'الجلديه', 'description' => 'Skin specialist']);
    }
}
