<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncidentAgencySupport extends Model
{
    use HasFactory;

    protected $fillable = [
        'incident_id',
        'partner_agency_id',
        'support_type',
        'notified_at',
        'notification_id',
        'delivery_status',
        'delivery_error',
    ];

    protected $casts = [
        'notified_at' => 'datetime',
    ];

    public function incident(): BelongsTo
    {
        return $this->belongsTo(EmergencyIncident::class);
    }

    public function partnerAgency(): BelongsTo
    {
        return $this->belongsTo(PartnerAgency::class);
    }

    public function notification(): BelongsTo
    {
        return $this->belongsTo(Notification::class);
    }
}
