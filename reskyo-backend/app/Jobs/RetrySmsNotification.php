<?php

namespace App\Jobs;

use App\Services\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Chapter II 2.5.1.10: retry failed SMS deliveries with backoff so a transient
 * modem/network outage does not lose an emergency message.
 */
class RetrySmsNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function handle(NotificationService $notifications): void
    {
        $notifications->retryDueSms();
    }
}
