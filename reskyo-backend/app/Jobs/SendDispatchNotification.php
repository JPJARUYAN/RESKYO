<?php

namespace App\Jobs;

use App\Models\Dispatch;
use App\Services\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Delivers a single dispatch assignment to one responder through push (FCM)
 * and SMS. Real providers are wired in later phases; each delivery is logged
 * and its outbound Notification row is tracked so nothing is silently lost.
 */
class SendDispatchNotification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Dispatch $dispatch) {}

    public function handle(NotificationService $notifications): void
    {
        $incident = $this->dispatch->incident->load('incidentType', 'barangay');
        $responder = $this->dispatch->volunteerResponder->load('user');
        $user = $responder->user;

        $title = $responder->isOfficial()
            ? 'CDRRMO assignment: '.($incident->incidentType->name ?? 'Emergency')
            : 'New dispatch: '.($incident->incidentType->name ?? 'Emergency');

        $body = sprintf(
            '%s near %s. Type: %s. Location: %.5f, %.5f. %s',
            $responder->isOfficial() ? 'You have been directed to respond' : 'Incident reported',
            $incident->barangay?->name ?? 'your area',
            $incident->incidentType->name ?? 'Emergency',
            $incident->latitude,
            $incident->longitude,
            $responder->isOfficial()
                ? 'Proceed to the scene and update your status in the app.'
                : 'Please respond within the app.',
        );
        $metadata = [
            'type' => 'dispatch',
            'incident_id' => $incident->id,
            'dispatch_id' => $this->dispatch->id,
            'latitude' => $incident->latitude,
            'longitude' => $incident->longitude,
            'incident_type' => $incident->incidentType?->name,
            'incident_type_slug' => $incident->incidentType?->slug,
            'barangay' => $incident->barangay?->name,
            'location' => $incident->barangay?->name,
            'description' => $incident->description,
        ];

        // Push via FCM (device tokens) - provider may be unconfigured in dev.
        $pushToken = $user->deviceTokens()->latest('id')->value('token');
        $notifications->sendPush($user, $title, $body, $metadata, $pushToken);

        // SMS via Twilio.
        $notifications->sendSms($responder->phone, $title.' - '.$body, $metadata);

        Log::info('Dispatch notification queued', [
            'dispatch_id' => $this->dispatch->id,
            'responder_user_id' => $user->id,
        ]);
    }
}
