<?php

namespace App\Policies;

use App\Models\Dispatch;
use App\Models\User;

class DispatchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isCdrrmoPersonnel()
            || $user->isResponder();
    }

    public function respond(User $user, Dispatch $dispatch): bool
    {
        // Only the assigned responder may accept/decline/update their dispatch.
        return $user->isResponder()
            && $dispatch->volunteer_responder_id === $user->volunteerResponder?->id;
    }

    public function manage(User $user, Dispatch $dispatch): bool
    {
        return $user->isCdrrmoPersonnel();
    }
}
