<?php

namespace App\Models;

use App\Models\Protocol;
use Illuminate\Database\Eloquent\Model;

class ProtocolItem extends Model
{
     protected $fillable = [
        'protocol_id',
        'medicine_name',
        'dosage',
        'frequency',
        'duration',
        'notes',
    ];

    public function protocol()
    {
        return $this->belongsTo(Protocol::class);
    }
}
