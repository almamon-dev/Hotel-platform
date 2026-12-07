<?php

namespace App\Modules\SaasPlatform\Models;

use App\Models\User;
use App\Modules\Pms\Models\Booking;
use App\Modules\Pms\Models\Room;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'subdomain',
        'custom_domain',
        'email',
        'phone',
        'city',
        'country',
        'bin_tin',
        'currency',
        'plan',
        'region',
        'isolation_mode',
        'status',
        'health_score',
        'trial_ends_at',
        'suspended_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'datetime',
            'suspended_at' => 'datetime',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function modules(): HasMany
    {
        return $this->hasMany(TenantModule::class);
    }
}
