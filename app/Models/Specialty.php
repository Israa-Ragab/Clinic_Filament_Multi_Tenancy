<?php

namespace App\Models;

use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\Service;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Specialty extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name_ar', 'name_en', 'description', 'is_active'
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function doctors()
    {
        return $this->belongsToMany(Doctor::class, 'doctor_specialty_service')
            ->withPivot(['service_id', 'price']);
    }

    public function services()
    {
        return $this->belongsToMany(Service::class, 'specialty_service');
    }
}
