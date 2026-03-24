<?php
namespace App\Models;

use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\Nurse;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements HasTenants, FilamentUser
{
    use HasFactory;
    use Notifiable, SoftDeletes, HasRoles;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'status',
        'clinic_id'
    ];

    protected $hidden = ['password'];

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function getTenants(Panel $panel): Collection
    {

        return collect([$this->clinic])->filter();
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function canAccessTenant(Model $tenant): bool
    {

        if ($this->clinic_id !== $tenant->id) {
            return false;
        }

        if ($this->hasRole('doctor')) {
            $admin = self::role('admin')
                ->where('clinic_id', $this->clinic_id)
                ->first();

            if (!$admin) return false;

            return $admin->subscriptions()
                ->where('status', 'active')
                ->where('end_date', '>', now())
                ->exists();
        }

        return $this->subscriptions()
            ->where('status', 'active')
            ->where('end_date', '>', now())
            ->exists();
    }


    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }

    public function doctor()
    {
        return $this->hasOne(Doctor::class);
    }

    public function nurse()
    {
        return $this->hasOne(Nurse::class);
    }
}
