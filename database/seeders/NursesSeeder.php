<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Nurse;
use App\Models\User;

class NursesSeeder extends Seeder
{
    public function run(): void
    {
        $mona = User::where('email', 'mona@clinic.com')->first();

        Nurse::create([
            'user_id' => $mona->id,
            'is_active' => true,
        ]);
    }
}
