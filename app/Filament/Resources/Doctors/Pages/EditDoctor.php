<?php

namespace App\Filament\Resources\Doctors\Pages;

use App\Filament\Resources\Doctors\DoctorResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;

class EditDoctor extends EditRecord
{
    protected static string $resource = DoctorResource::class;

    protected function getHeaderActions(): array {
        return [
            \Filament\Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $user = $this->record->user;
        
        $currentRecord = DB::table('doctor_specialty_service')
            ->where('doctor_id', $this->record->id)
            ->first();
        
        if ($user) {
            $data['user'] = [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'specialty_id' => $currentRecord?->specialty_id,
            ];
        }
        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data) {
          
            $userData = $data['user'];
            // dd($userData);
            unset($userData['specialty_id']); 
            $record->user->update($userData);

         
            $record->update([
                'license_number' => $data['license_number'] ?? $record->license_number,
                'is_active' => $data['is_active'] ?? $record->is_active,
            ]);
            
            return $record;
        });
    }
}