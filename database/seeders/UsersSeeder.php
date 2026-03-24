<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
         // Admin
        User::create([
            'name' => 'Admin',
            'email' => 'admin@clinic.com',
            'password' => Hash::make('password'),
            'phone' => '0123456789',
            'status' => 'active',
        ]);

        // Doctor Users
        User::create([
            'name' => 'Dr. Ahmed',
            'email' => 'ahmed@clinic.com',
            'password' => Hash::make('password'),
            'phone' => '0123456781',
            'status' => 'active',
        ]);

        User::create([
            'name' => 'Dr. Sara',
            'email' => 'sara@clinic.com',
            'password' => Hash::make('password'),
            'phone' => '0123456782',
            'status' => 'active',
        ]);

        // Nurse Users
        User::create([
            'name' => 'Nurse Mona',
            'email' => 'mona@clinic.com',
            'password' => Hash::make('password'),
            'phone' => '0123456783',
            'status' => 'active',
        ]);
    }
}
