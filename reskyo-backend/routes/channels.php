<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('incident.{incidentId}', function ($user) {
    return $user->isCdrrmoPersonnel();
});
