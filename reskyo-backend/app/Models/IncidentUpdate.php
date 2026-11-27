<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncidentUpdate extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    public const CREATED_AT = 'created_at';

    protected $fillable = [
        'incident_id',
        'actor_user_id',
        'actor_role',
        'event_type',
        'message',
    ];

    public function incident(): BelongsTo
    {
        return $this->belongsTo(EmergencyIncident::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
