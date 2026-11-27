<?php

namespace App\Listeners;

use App\Events\IncidentDispatched;
use App\Jobs\SendDispatchNotification;
use App\Models\Dispatch;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Sends FCM push (kreait/laravel-firebase) + SMS (Android SMS Gateway) to the
 * responders assigned to a dispatched incident. Queued so the API request that
 * triggers the dispatch never blocks on notification I/O.
 */
class SendDispatchNotifications implements ShouldQueue
{
    use InteractsWithQueue;

    public function handle(IncidentDispatched $event): void
    {
        $event->incident->dispatches()
            ->where('status', '!=', Dispatch::STATUS_DECLINED)
            ->get()
            ->each(function (Dispatch $dispatch) {
                dispatch(new SendDispatchNotification($dispatch));
            });
    }
}
