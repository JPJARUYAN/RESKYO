<?php

namespace App\Events;

use App\Models\EmergencyIncident;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class IncidentDispatched
{
    use Dispatchable, SerializesModels;

    public function __construct(public EmergencyIncident $incident)
    {
    }
}
