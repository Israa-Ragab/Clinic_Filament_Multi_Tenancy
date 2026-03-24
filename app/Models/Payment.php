<?php

namespace App\Models;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\Service;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User;

class Payment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'appointment_id', 'service_id', 'patient_id',
        'created_by', 'amount', 'payment_date',
        'payment_method', 'status', 'notes'
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }
    
    public function user()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
    
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }


    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

   
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    
}
