<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Service;

class ServicesSeeder extends Seeder
{
    public function run(): void
    {
        Service::create(['name_en' => 'Consultation','name_ar' => 'استشارة' ,'description' => 'General consultation']);
        Service::create(['name_en' => 'Checkup', 'name_ar' => 'حجز' ,'description' => 'Routine checkup']);
        Service::create(['name_en' => 'Follow-up','name_ar' => 'متابعة' , 'description' => 'Follow-up visit']);
    }
}
