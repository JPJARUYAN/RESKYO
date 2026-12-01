<?php

namespace App\Http\Controllers\Api;

use App\Events\IncidentStatusChanged;
use App\Http\Controllers\Controller;
use App\Models\Dispatch;
use App\Models\EmergencyIncident;
use App\Services\ResponseGuidanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DispatchController extends Controller
{
    public function __construct(private readonly ResponseGuidanceService $guidance)
    {
    }

    /**
     * GET /api/dispatches - dispatch assignments for the authenticated responder,
     * newest first, with incident context (type, barangay, coordinates).
     */
    public function index(Request $request): JsonResponse
    {
        $responder = $request->user()->volunteerResponder;

        if (! $responder) {
            return response()->json(['message' => 'No responder profile for this account.'], 403);
        }

        $dispatches = Dispatch::with([
            'incident.incidentType',
            'incident.barangay',
            'volunteerResponder.user',
        ])
            ->where('volunteer_responder_id', $responder->id)
            ->latest('assigned_at')
            ->limit(min((int) $request->query('limit', 50), 200))
            ->get();

        // Attach the responder guidance (equipment checklist, safety reminders
        // and the AI scene note) to every assignment in the same response.
        $dispatches->each(function (Dispatch $dispatch): void {
            $dispatch->setAttribute('guidance', $this->guidance->forIncident($dispatch->incident));
        });

        return response()->json(['dispatches' => $dispatches]);
    }

    /**
     * PATCH /api/dispatches/{dispatch}
     *
     * Responder-facing status update using the exact Phase 0 vocabulary:
     *   accepted | declined | en_route | arrived_on_scene | operation_ongoing | incident_completed
     */
    public function update(Request $request, Dispatch $dispatch): JsonResponse
    {
        $this->authorize('respond', $dispatch);

        $data = $request->validate([
            'status' => ['required', 'string', Rule::in(Dispatch::statuses())],
            'note' => ['nullable', 'string'],
        ]);

        $status = $data['status'];

        // A CDRRMO field responder is directed to the scene and cannot decline.
        if ($status === Dispatch::STATUS_DECLINED
            && $dispatch->volunteerResponder?->isOfficial()) {
            return response()->json([
                'message' => 'CDRRMO responders cannot decline an assignment. Contact dispatch if you are unavailable.',
            ], 422);
        }

        if (! $dispatch->canTransitionTo($status)) {
            return response()->json([
                'message' => "Invalid dispatch status transition from '{$dispatch->status}' to '{$status}'.",
            ], 422);
        }

        $now = now();

        $dispatch->forceFill([
            'status' => $status,
            'acknowledged_at' => in_array($status, [
                Dispatch::STATUS_ACCEPTED,
                Dispatch::STATUS_EN_ROUTE,
                Dispatch::STATUS_ARRIVED_ON_SCENE,
                Dispatch::STATUS_OPERATION_ONGOING,
                Dispatch::STATUS_INCIDENT_COMPLETED,
            ], true) ? ($dispatch->acknowledged_at ?? $now) : null,
            'completed_at' => in_array($status, [
                Dispatch::STATUS_DECLINED,
                Dispatch::STATUS_INCIDENT_COMPLETED,
            ], true) ? $now : null,
        ])->save();

        $this->recordAudit($dispatch, $status, $data['note'] ?? null, $request->user());

        $incident = $dispatch->incident;

        // Drive the incident-level status when the last active responder finishes.
        if ($status === Dispatch::STATUS_INCIDENT_COMPLETED) {
            $this->maybeResolveIncident($incident);
        }

        $fresh = $dispatch->fresh()->load([
            'incident.incidentType',
            'incident.barangay',
            'volunteerResponder.user',
        ]);
        $fresh->setAttribute('guidance', $this->guidance->forIncident($fresh->incident));

        return response()->json(['dispatch' => $fresh]);
    }

    protected function recordAudit(Dispatch $dispatch, string $status, ?string $note, $actor): void
    {
        $map = [
            Dispatch::STATUS_ACCEPTED => 'dispatch_accepted',
            Dispatch::STATUS_DECLINED => 'dispatch_declined',
            Dispatch::STATUS_EN_ROUTE => 'en_route',
            Dispatch::STATUS_ARRIVED_ON_SCENE => 'arrived_on_scene',
            Dispatch::STATUS_OPERATION_ONGOING => 'operation_ongoing',
            Dispatch::STATUS_INCIDENT_COMPLETED => 'incident_completed',
        ];

        $eventType = $map[$status] ?? 'note';
        $message = $note ?? ucfirst(str_replace('_', ' ', $status)).' by '.$actor->name.'.';

        $dispatch->incident->recordUpdate($eventType, $message, $actor);
    }

    protected function maybeResolveIncident(EmergencyIncident $incident): void
    {
        $hasActiveDispatch = $incident->dispatches()
            ->whereIn('status', [
                Dispatch::STATUS_ASSIGNED,
                Dispatch::STATUS_ACCEPTED,
                Dispatch::STATUS_EN_ROUTE,
                Dispatch::STATUS_ARRIVED_ON_SCENE,
                Dispatch::STATUS_OPERATION_ONGOING,
            ])
            ->exists();

        if (! $hasActiveDispatch && $incident->status !== EmergencyIncident::STATUS_RESOLVED) {
            $previousStatus = $incident->status;
            $incident->forceFill(['status' => EmergencyIncident::STATUS_RESOLVED])->save();
            $incident->recordUpdate('incident_resolved', 'Incident resolved by all assigned responders.');
            event(new IncidentStatusChanged($incident->fresh(), $previousStatus));
        }
    }
}
