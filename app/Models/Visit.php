<?php

namespace App\Models;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\MedicalHistory;
use App\Models\Nurse;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\Protocol;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Visit extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'appointment_id', 'patient_id', 'doctor_id',
        'nurse_id', 'check_in_time', 'protocol_id',
        'check_out_time', 'status'
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function nurse()
    {
        return $this->belongsTo(Nurse::class);
    }

    public function medicalHistory() {
        return $this->hasOne(MedicalHistory::class, 'visit_id');
    }

    public function prescription()
    {
        
        return $this->hasOne(Prescription::class,'visit_id');
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }
    
    public function protocol()
    {
        return $this->belongsTo(Protocol::class);
    }

}

