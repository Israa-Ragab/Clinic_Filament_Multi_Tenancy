<?php

namespace App\Models;

use App\Models\AppointmentService;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\MedicalHistory;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Prescription;
use App\Models\Specialty;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Appointment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'patient_id', 'doctor_id', 'specialty_id',
        'appointment_date', 'appointment_time',
        'created_by', 'status'
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }
    
    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function services()
    {
        return $this->hasMany(AppointmentService::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
    public function isPaid(): bool
    {
        return $this->payments()->where('status', 'paid')->exists();
    }
    public function specialty()
    {
        return $this->belongsTo(Specialty::class);
    }
    public function medicalHistory() {
        return $this->hasOne(MedicalHistory::class, 'visit_id');
    }

    // داخل ملف Appointment.php
    public function medicalHistories() // حولتها لجمع لتناسب الـ Relation Manager
    {
        // ابحثي عن العمود الصحيح في جدول medical_histories الذي يربط بالموعد
        return $this->hasMany(MedicalHistory::class, 'appointment_id'); 
    }

    public function visit()
    {
        return $this->hasOne(Visit::class);
    }

    // public function prescription() {
    //     return $this->hasOne(Prescription::class, 'visit_id');
    // }

    public function prescription()
    {
        return $this->hasOneThrough(Prescription::class, Visit::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
