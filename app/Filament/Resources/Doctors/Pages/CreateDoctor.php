<?php

namespace App\Filament\Resources\Doctors\Pages;

use App\Filament\Resources\Doctors\DoctorResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateDoctor extends CreateRecord
{
    protected static string $resource = DoctorResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {

        return $data;
    }


    protected function afterFill(): void
    {
        $specialtyId = request()->query('specialty_id');

        if ($specialtyId) {


            $this->form->fill([
                'user' => [
                    'specialty_id' => $specialtyId,
                ],
            ]);
        }
    }

    protected function handleRecordCreation(array $data): Model
    {
        $userData = $data['user'] ?? [];
        $specialtiesData = $data['specialties'] ?? [];


        $currentClinicId = filament()->getTenant()->id;


        $user = \App\Models\User::create([
            'name'      => $userData['name'],
            'email'     => $userData['email'],
            'phone'     => $userData['phone'],
            'password'  => bcrypt($userData['password'] ?? 'password123'),
            'clinic_id' => $currentClinicId,
        ]);

        // $user->assignRole('doctor');

        $doctor = static::getModel()::create([
            'user_id'        => $user->id,
            'clinic_id'      => $currentClinicId,
            'license_number' => $data['license_number'],
            'is_active'      => $data['is_active'],
        ]);

       
        foreach ($specialtiesData as $item) {
            \Illuminate\Support\Facades\DB::table('doctor_specialty_service')->insert([
                'doctor_id'    => $doctor->id,
                'specialty_id' => $userData['specialty_id'],
                'service_id'   => $item['service_id'],
                'price'        => $item['price'],
                'duration_minutes'    => $item['duration_minutes'] ?? 20,
                'is_active'    => $item['is_active'] ?? true,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);
        }

        return $doctor;
    }
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
