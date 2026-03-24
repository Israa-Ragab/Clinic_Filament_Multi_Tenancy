<?php

namespace App\Models;

use App\Models\Doctor;
use App\Models\Service;
use App\Models\Specialty;
use Illuminate\Database\Eloquent\Model;

class DoctorSpecialtyService extends Model
{
    //
    protected $table = 'doctor_specialty_service';
    protected $fillable = ['doctor_id', 'specialty_id', 'service_id', 'price', 'duration_minutes','is_active'];

    public function specialty() { return $this->belongsTo(Specialty::class); }
    public function service() { return $this->belongsTo(Service::class); }
    public function doctor() { return $this->belongsTo(Doctor::class); }
}
