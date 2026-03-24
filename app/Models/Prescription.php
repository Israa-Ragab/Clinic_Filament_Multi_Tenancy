<?php

namespace App\Models;

use App\Models\Clinic;
use App\Models\PrescriptionItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Prescription extends Model
{
    use SoftDeletes;

    protected $fillable = ['visit_id', 'doctor_id', 'notes'];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }
    
    public function visit()
    {
        return $this->belongsTo(Visit::class);
    }

    public function items()
    {
        return $this->hasMany(PrescriptionItem::class);
    }
}

