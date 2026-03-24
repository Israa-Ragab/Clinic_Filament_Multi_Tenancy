<?php

namespace App\Models;

use App\Models\Clinic;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Nurse extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'is_active'
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }
    
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
