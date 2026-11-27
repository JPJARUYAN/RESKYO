<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResponderLocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'volunteer_responder_id',
        'latitude',
        'longitude',
        'captured_at',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'captured_at' => 'datetime',
    ];

    public function volunteerResponder(): BelongsTo
    {
        return $this->belongsTo(VolunteerResponder::class);
    }
}
