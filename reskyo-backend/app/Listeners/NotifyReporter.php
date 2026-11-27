<?php

namespace App\Listeners;

use App\Events\IncidentStatusChanged;
use App\Models\User;
use App\Services\NotificationService;
use App\Support\StatusCatalog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Sends an FCM push notification to the reporter when their incident's
 * status changes (§2.5.3.5 — resident notifications), with an SMS copy for
 * the key verify/dispatch/resolve milestones so the reporter is still reached
 * when mobile data is unavailable (§2.5.1.10, C-K14).
 */
class NotifyReporter implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Status changes that are important enough to also deliver by SMS.
     */
    private const SMS_STATUSES = [
        'verified',
        'dispatched',
        'resolved',
    ];

    public function handle(IncidentStatusChanged $event): void
    {
        $notifications = app(NotificationService::class);
        $incident = $event->incident->load(['incidentType', 'reporter.resident', 'reporter.volunteerResponder']);

        $reporter = $incident->reporter;

        if (! $reporter) {
            return;
        }

        $statusMeta = StatusCatalog::resident($incident->status);
        $typeName = $incident->incidentType?->name ?? 'Emergency';

        $title = 'Incident Update — '.$typeName;
        $body = sprintf(
            'Your incident #%d (%s) status has been updated to: %s.',
            $incident->id,
            $typeName,
            $statusMeta['label'],
        );

        $metadata = [
            'type' => 'status',
            'incident_id' => $incident->id,
            'status' => $incident->status,
            'status_label' => $statusMeta['label'],
            'incident_type' => $typeName,
            'latitude' => $incident->latitude,
            'longitude' => $incident->longitude,
        ];

        $notifications->sendPush($reporter, $title, $body, $metadata);

        $phone = $reporter->resident?->phone ?? $reporter->volunteerResponder?->phone;

        if (filled($phone) && in_array($incident->status, self::SMS_STATUSES, true)) {
            $notifications->sendSms($phone, $title.' - '.$body, $metadata);
        }
    }
}
