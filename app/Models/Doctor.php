<?php

namespace App\Models;

use App\Models\Clinic;
use App\Models\DoctorSpecialtyService;
use App\Models\Service;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Doctor extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'license_number', 'is_active'
    ];
    protected static function boot()
    {
        parent::boot();

        static::created(function ($doctor) {
            if ($doctor->user) {
                $doctor->user->assignRole('doctor');
            }
        });
    }

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }
    
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function specialties()
    {
        return $this->belongsToMany(Specialty::class, 'doctor_specialty_service')
            ->withPivot(['service_id', 'price', 'is_active']);
    }

    public function services()
    {
        return $this->belongsToMany(Service::class, 'doctor_specialty_service')
            ->withPivot(['specialty_id', 'price', 'is_active','duration_minutes'])
            ->withTimestamps();
    }
    public function doctorSpecialtyServices()
    {
        return $this->hasMany(DoctorSpecialtyService::class);
    }
}
