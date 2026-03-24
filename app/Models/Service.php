<?php

namespace App\Models;

use App\Models\Clinic;
use App\Models\Specialty;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name_ar', 'name_en', 'description', 'is_active','clinic_id'
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }
    
    public function specialties()
    {
        return $this->belongsToMany(Specialty::class, 'specialty_service');
    }
}
