<?php

namespace App\Models;

use App\Models\ProtocolItem;
use Illuminate\Database\Eloquent\Model;

class Protocol extends Model
{
    //
    protected $fillable = ['name', 'description', 'doctor_id', 'clinic_id','created_by'];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

     public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function items()
    {
        return $this->hasMany(ProtocolItem::class);
    }
}
