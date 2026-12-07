<?php

namespace App\Modules\Pms\Models;

use App\Modules\SaasPlatform\Models\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    protected $fillable = [
        'tenant_id',
        'room_id',
        'guest_name',
        'guest_email',
        'check_in',
        'check_out',
        'total_cents',
        'status',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}

