<?php

namespace App\Policies;

use App\Models\EmergencyIncident;
use App\Models\User;

class IncidentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isCdrrmoPersonnel()
            || $user->isResponder();
    }

    public function view(User $user, EmergencyIncident $incident): bool
    {
        if ($user->isCdrrmoPersonnel() || $incident->reporter_id === $user->id) {
            return true;
        }

        // Chapter II 2.6.2: responders only see incidents assigned to them.
        if ($user->isResponder()) {
            return $incident->dispatches()
                ->where('volunteer_responder_id', $user->volunteerResponder?->id)
                ->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isResident()
            || $user->isResponder()
            || $user->isCdrrmoPersonnel();
    }

    public function verify(User $user, EmergencyIncident $incident): bool
    {
        return $user->isCdrrmoPersonnel()
            && $incident->status === EmergencyIncident::STATUS_PENDING_VERIFICATION;
    }

    public function dispatch(User $user, EmergencyIncident $incident): bool
    {
        return $user->isCdrrmoPersonnel()
            && in_array($incident->status, [
                EmergencyIncident::STATUS_PENDING_VERIFICATION,
                EmergencyIncident::STATUS_VERIFIED,
                EmergencyIncident::STATUS_DISPATCHED,
                EmergencyIncident::STATUS_ONGOING,
            ], true);
    }

    public function updateStatus(User $user, EmergencyIncident $incident): bool
    {
        if ($user->isCdrrmoPersonnel()) {
            return true;
        }

        if ($user->isResponder()) {
            return $incident->dispatches()
                ->where('volunteer_responder_id', $user->volunteerResponder?->id)
                ->exists();
        }

        return false;
    }

    public function update(User $user, EmergencyIncident $incident): bool
    {
        return $user->isCdrrmoPersonnel()
            || $incident->reporter_id === $user->id;
    }

    public function delete(User $user, EmergencyIncident $incident): bool
    {
        return $user->isCdrrmoPersonnel();
    }
}
