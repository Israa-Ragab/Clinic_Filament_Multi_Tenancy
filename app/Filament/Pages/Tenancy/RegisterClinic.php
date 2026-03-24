<?php

namespace App\Filament\Pages\Tenancy;

use App\Models\Clinic;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Pages\Tenancy\RegisterTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class RegisterClinic extends RegisterTenant
{
    public static function getLabel(): string
    {
        return 'تسجيل عيادة جديدة';
    }

    // نغير التلميح البرمجي (Type Hint) ليطابق الأب
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([ 
                TextInput::make('name')
                    ->label('اسم العيادة')
                    ->required()
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn ($set, $state) => $set('slug', Str::slug($state))),
                
                TextInput::make('slug')
                    ->label('رابط العيادة')
                    ->required()
                    ->unique(Clinic::class, 'slug'),

                TextInput::make('address')
                    ->label('العنوان'),
            ]);
    }
    public static function canView(): bool
    {
       
        return ! auth()->user()->hasRole('doctor'); 
    }
    protected function handleRegistration(array $data): Model
    {
        $clinic = Clinic::create([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'address' => $data['address'] ?? null,
            'owner_id' => auth()->id(),
        ]);

        $user = auth()->user();
        $user->clinic_id = $clinic->id;
        $user->save();

        return $clinic;
    }
}