<?php

namespace App\Models;

use App\Models\User;
use Filament\Models\Contracts\HasName;
use Illuminate\Database\Eloquent\Model;

class Clinic extends Model implements HasName
{
    //
    protected $fillable = ['name', 'slug', 'address', 'phone', 'logo', 'owner_id'];

    public function members()
    {
        return $this->belongsToMany(User::class);
    }
    public function getFilamentName(): string
    {
        return $this->name;
    }

    public function getRouteKeyName()
    {
        return 'slug';
    }
}
