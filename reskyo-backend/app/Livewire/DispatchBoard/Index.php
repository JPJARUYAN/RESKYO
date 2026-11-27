<?php

namespace App\Livewire\DispatchBoard;

use App\Events\IncidentDispatched;
use App\Events\IncidentStatusChanged;
use App\Models\Dispatch;
use App\Models\EmergencyIncident;
use App\Services\ResponderMatchingService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Index extends Component
{
    public ?int $incidentForDispatch = null;

    public string $responderId = '';

    protected function rules(): array
    {
        return [
            'responderId' => ['required', 'integer', 'exists:volunteer_responders,id'],
        ];
    }

    public function openManualDispatch(int $incidentId): void
    {
        $this->incidentForDispatch = $incidentId;
        $this->responderId = '';
        $this->resetValidation();
    }

    public function closeManualDispatch(): void
    {
        $this->incidentForDispatch = null;
        $this->responderId = '';
        $this->resetValidation();
    }

    /**
     * Chapter II 2.5.1.8: the operator may only assign a responder who is
     * currently ranked as nearby + available for this incident. This prevents
     * the manual picker from dispatching someone outside the geofence or
     * somebody who is already active on the incident.
     */
    public function dispatchResponder(): void
    {
        $data = $this->validate();

        $incident = EmergencyIncident::findOrFail($this->incidentForDispatch);
        Gate::authorize('dispatch', $incident);

        if (! in_array($incident->status, [
            EmergencyIncident::STATUS_VERIFIED,
            EmergencyIncident::STATUS_DISPATCHED,
            EmergencyIncident::STATUS_ONGOING,
        ], true)) {
            $this->addError('responderId', 'This incident is not accepting dispatch assignments.');
            return;
        }

        $matcher = app(ResponderMatchingService::class);
        $responderId = (int) $data['responderId'];

        $assigned = $matcher->alreadyAssignedIds($incident);
        $ranked = $matcher->findCandidates($incident)
            ->reject(fn ($responder) => $assigned->contains($responder->id));

        if (! $ranked->contains('id', $responderId)) {
            $this->addError(
                'responderId',
                'That responder is not in the ranked nearby/available list for this incident.'
            );
            return;
        }

        $wasVerified = $incident->status === EmergencyIncident::STATUS_VERIFIED;

        $dispatches = $matcher->dispatchSelected($incident, [$responderId]);

        if ($dispatches->isEmpty()) {
            $this->addError('responderId', 'This responder could not be dispatched. Refresh and try again.');
            return;
        }

        if ($wasVerified) {
            $incident->forceFill(['status' => EmergencyIncident::STATUS_DISPATCHED])->save();

            event(new IncidentStatusChanged($incident->fresh(), EmergencyIncident::STATUS_VERIFIED));
            event(new IncidentDispatched(
                $incident->fresh()->load('dispatches.volunteerResponder.user')
            ));
        }

        $incident->recordUpdate(
            'dispatched',
            'Responder dispatched manually by CDRRMO from the ranked nearby list.',
            auth()->user()
        );

        session()->flash('status', "Responder dispatched to incident #{$incident->id}.");
        $this->closeManualDispatch();
    }

    public function updateStatus(int $dispatchId, string $status): void
    {
        $dispatch = Dispatch::with('incident')->findOrFail($dispatchId);
        abort_unless(in_array($status, Dispatch::statuses(), true), 422);

        $dispatch->update([
            'status' => $status,
            'acknowledged_at' => $status === Dispatch::STATUS_ACCEPTED && ! $dispatch->acknowledged_at ? now() : $dispatch->acknowledged_at,
            'completed_at' => $status === Dispatch::STATUS_INCIDENT_COMPLETED ? now() : null,
        ]);

        $eventType = $this->eventTypeFor($status);
        if ($eventType) {
            $dispatch->incident->recordUpdate($eventType, 'Dispatch status updated to '.$status.' by CDRRMO.', auth()->user());
        }

        session()->flash('status', "Dispatch #{$dispatch->id} marked as {$status}.");
    }

    public function resolve(int $incidentId): void
    {
        $incident = EmergencyIncident::with('dispatches')->findOrFail($incidentId);

        $incident->forceFill(['status' => EmergencyIncident::STATUS_RESOLVED])->save();

        $incident->dispatches
            ->where('status', Dispatch::STATUS_INCIDENT_COMPLETED)
            ->each(fn (Dispatch $dispatch) => $dispatch->update([
                'status' => Dispatch::STATUS_INCIDENT_COMPLETED,
                'completed_at' => now(),
            ]));

        $incident->recordUpdate('incident_resolved', 'Incident resolved by CDRRMO.', auth()->user());

        session()->flash('status', "Incident #{$incident->id} marked as resolved.");
    }

    protected function eventTypeFor(string $status): ?string
    {
        return match ($status) {
            Dispatch::STATUS_ASSIGNED => 'dispatched',
            Dispatch::STATUS_ACCEPTED => 'dispatch_accepted',
            Dispatch::STATUS_DECLINED => 'dispatch_declined',
            Dispatch::STATUS_EN_ROUTE => 'responder_en_route',
            Dispatch::STATUS_ARRIVED_ON_SCENE => 'responder_arrived',
            Dispatch::STATUS_OPERATION_ONGOING => 'operation_started',
            Dispatch::STATUS_INCIDENT_COMPLETED => 'incident_completed',
            default => null,
        };
    }

    public function render(): View
    {
        $activeIncidents = EmergencyIncident::with(['incidentType', 'barangay', 'dispatches.volunteerResponder.user'])
            ->whereIn('status', [
                EmergencyIncident::STATUS_VERIFIED,
                EmergencyIncident::STATUS_DISPATCHED,
                EmergencyIncident::STATUS_ONGOING,
            ])
            ->latest('updated_at')
            ->get();

        $recentResolved = EmergencyIncident::with(['incidentType'])
            ->where('status', EmergencyIncident::STATUS_RESOLVED)
            ->latest('updated_at')
            ->limit(5)
            ->get();

        // Only compute the ranked candidate list for the incident the operator
        // is currently assigning, so the picker matches the detail page.
        $rankedCandidates = collect();
        if ($this->incidentForDispatch !== null) {
            $incident = $activeIncidents->firstWhere('id', $this->incidentForDispatch);

            if ($incident) {
                $matcher = app(ResponderMatchingService::class);
                $assigned = $matcher->alreadyAssignedIds($incident);

                $rankedCandidates = $matcher->findCandidates($incident)
                    ->reject(fn ($responder) => $assigned->contains($responder->id))
                    ->values();
            }
        }

        return view('livewire.dispatch-board.index', [
            'activeIncidents' => $activeIncidents,
            'recentResolved' => $recentResolved,
            'rankedCandidates' => $rankedCandidates,
        ]);
    }
}
