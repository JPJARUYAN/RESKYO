<?php

namespace App\Events;

use App\Models\EmergencyIncident;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired whenever an incident's status changes so the reporter can be
 * notified via FCM push (§2.5.3.5 — resident notifications).
 */
class IncidentStatusChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public EmergencyIncident $incident,
        public string $previousStatus,
    ) {}
}
