<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Remembers that a CDRRMO operator reviewed a "possible duplicate" pair and
 * decided the two reports are separate incidents.
 */
class IncidentDuplicateDismissal extends Model
{
    protected $fillable = [
        'incident_id',
        'duplicate_incident_id',
        'dismissed_by',
    ];

    public function incident(): BelongsTo
    {
        return $this->belongsTo(EmergencyIncident::class, 'incident_id');
    }

    public function duplicateIncident(): BelongsTo
    {
        return $this->belongsTo(EmergencyIncident::class, 'duplicate_incident_id');
    }

    public function dismisser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dismissed_by');
    }
}
