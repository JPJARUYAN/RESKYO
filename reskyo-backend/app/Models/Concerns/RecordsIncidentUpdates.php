<?php

namespace App\Models\Concerns;

use App\Models\IncidentUpdate;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Centralizes all incident_updates (timeline/audit) writes so every part of
 * the system records lifecycle events through one code path.
 */
trait RecordsIncidentUpdates
{
    /**
     * Append an entry to the incident's timeline.
     *
     * @param  string  $eventType  one of the incident_updates.event_type vocabulary
     * @param  string|null  $message  human-readable timeline text
     * @param  User|Model|null  $actor  user who performed the action (or null for system)
     */
    public function recordUpdate(string $eventType, ?string $message = null, ?Model $actor = null): IncidentUpdate
    {
        return $this->incidentUpdates()->create([
            'actor_user_id' => $actor?->id,
            'actor_role' => $actor?->role ?? 'system',
            'event_type' => $eventType,
            'message' => $message,
        ]);
    }
}
