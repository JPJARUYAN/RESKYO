<?php

namespace App\Livewire\Incidents;

use App\Events\IncidentDispatched;
use App\Events\IncidentStatusChanged;
use App\Models\EmergencyIncident;
use App\Models\PartnerAgency;
use App\Services\AgencySupportService;
use App\Services\AiAssessmentService;
use App\Services\DuplicateIncidentService;
use App\Services\ResponderMatchingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Detail extends Component
{
    public EmergencyIncident $incident;

    public string $agencyId = '';

    public string $supportType = '';

    /** @var array<int, int|string> responders ticked on the verified incident */
    public array $selectedResponderIds = [];

    public function mount(EmergencyIncident $incident): void
    {
        $this->incident = $incident;
    }

    /**
     * Mark the report as reviewed before/without dispatching it.
     */
    public function acknowledge(): void
    {
        Gate::authorize('updateStatus', $this->incident);

        if ($this->incident->acknowledged_at === null) {
            $this->incident->forceFill([
                'acknowledged_at' => now(),
                'acknowledged_by' => auth()->id(),
            ])->save();

            $this->incident->recordUpdate(
                'incident_acknowledged',
                'Incident reviewed and acknowledged by '.auth()->user()->name.'.',
                auth()->user()
            );

            session()->flash('status', 'Incident acknowledged.');
        }

        $this->incident->refresh();
    }

    /**
     * Run (or re-run) the AI Initial Assessment on demand. Results are shown
     * as a suggestion only; the operator still verifies the report.
     */
    public function runAiAssessment(AiAssessmentService $assessments): void
    {
        Gate::authorize('view', $this->incident);

        $this->incident = $assessments->assess($this->incident->fresh());

        session()->flash('status', 'AI Initial Assessment updated — review it before verifying.');
    }

    /**
     * Chapter II 2.5.1.6 / 2.5.1.8: verification only confirms the report is
     * genuine. It does NOT notify or dispatch anybody — the operator then
     * reviews the ranked nearby candidates and picks who to assign.
     */
    public function verify(): void
    {
        Gate::authorize('verify', $this->incident);

        $previous = $this->incident->status;

        $this->incident->forceFill([
            'status' => EmergencyIncident::STATUS_VERIFIED,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ])->save();

        event(new IncidentStatusChanged($this->incident->fresh(), $previous));

        $this->incident->recordUpdate(
            'incident_verified',
            'Incident verified. Ranked nearby responders are ready for selection.',
            auth()->user()
        );

        session()->flash('status', 'Incident verified — choose the responders to dispatch.');
        $this->incident->refresh();
    }

    /**
     * Dispatch only the responders ticked in the ranked candidate list.
     */
    public function dispatchSelected(): void
    {
        Gate::authorize('dispatch', $this->incident);

        if ($this->incident->status !== EmergencyIncident::STATUS_VERIFIED) {
            $this->addError('selectedResponderIds', 'Verify the incident before dispatching responders.');
            return;
        }

        $this->validate([
            'selectedResponderIds' => ['required', 'array', 'min:1'],
            'selectedResponderIds.*' => ['integer'],
        ], [
            'selectedResponderIds.required' => 'Select at least one responder to dispatch.',
            'selectedResponderIds.min' => 'Select at least one responder to dispatch.',
        ]);

        $dispatches = app(ResponderMatchingService::class)
            ->dispatchSelected($this->incident, $this->selectedResponderIds);

        if ($dispatches->isEmpty()) {
            $this->addError('selectedResponderIds', 'None of the selected responders are still nearby and available.');
            return;
        }

        $this->finalizeDispatch(
            $dispatches,
            "Incident verified and {$dispatches->count()} selected responder(s) dispatched."
        );
    }

    /**
     * Convenience path for a mass response: dispatch every nearby candidate.
     */
    public function dispatchAllNearby(): void
    {
        Gate::authorize('dispatch', $this->incident);

        if ($this->incident->status !== EmergencyIncident::STATUS_VERIFIED) {
            $this->addError('selectedResponderIds', 'Verify the incident before dispatching responders.');
            return;
        }

        $dispatches = app(ResponderMatchingService::class)->dispatchNearest($this->incident);

        if ($dispatches->isEmpty()) {
            $this->addError('selectedResponderIds', 'No nearby available responders were found.');
            return;
        }

        $this->finalizeDispatch(
            $dispatches,
            "Incident verified and {$dispatches->count()} nearby responder(s) dispatched."
        );
    }

    /**
     * Shared post-dispatch bookkeeping: flip the incident, notify the reporter,
     * notify the responders, and append the audit trail.
     *
     * @param  \Illuminate\Support\Collection<int, \App\Models\Dispatch>  $dispatches
     */
    protected function finalizeDispatch($dispatches, string $message): void
    {
        DB::transaction(function () use ($dispatches, $message) {
            $this->incident->forceFill([
                'status' => EmergencyIncident::STATUS_DISPATCHED,
            ])->save();

            $this->incident->recordUpdate('dispatched', $message, auth()->user());
        });

        event(new IncidentStatusChanged($this->incident->fresh(), EmergencyIncident::STATUS_VERIFIED));

        event(new IncidentDispatched(
            $this->incident->fresh()->load('dispatches.volunteerResponder.user')
        ));

        $this->selectedResponderIds = [];
        $this->resetValidation();
        $this->incident->refresh();

        session()->flash('status', $message);
    }

    /**
     * Partner Agency Coordination (Chapter II 2.10.2): deliver a geotagged
     * support request to an external organization by SMS and log the attempt.
     */
    public function requestSupport(): void
    {
        Gate::authorize('updateStatus', $this->incident);

        $this->validate([
            'agencyId' => ['required', 'integer', 'exists:partner_agencies,id'],
            'supportType' => ['nullable', 'string', 'max:255'],
        ]);

        $agency = PartnerAgency::findOrFail($this->agencyId);

        $support = app(AgencySupportService::class)->request(
            $this->incident,
            $agency,
            $this->supportType,
            auth()->user()
        );

        $this->incident->recordUpdate(
            'agency_support_requested',
            "Support requested from {$agency->name} via SMS ({$support->delivery_status}).",
            auth()->user()
        );

        $this->reset('supportType', 'agencyId');
        $this->incident->refresh();

        session()->flash(
            'status',
            $support->delivery_status === 'sent'
                ? "Support request sent to {$agency->name}."
                : "Support request logged for {$agency->name}, but SMS delivery failed: {$support->delivery_error}"
        );
    }

    /**
     * Fold another report into this incident as a duplicate.
     */
    public function mergeDuplicate(int $duplicateId): void
    {
        Gate::authorize('updateStatus', $this->incident);

        $duplicate = EmergencyIncident::findOrFail($duplicateId);
        Gate::authorize('updateStatus', $duplicate);

        $previous = $duplicate->status;

        try {
            app(DuplicateIncidentService::class)->merge($duplicate, $this->incident, auth()->user());
        } catch (\RuntimeException|\InvalidArgumentException $e) {
            $this->addError('duplicates', $e->getMessage());
            return;
        }

        event(new IncidentStatusChanged($duplicate->fresh(), $previous));

        session()->flash('status', "Report #{$duplicateId} merged into incident #{$this->incident->id}.");
        $this->incident->refresh();
    }

    /**
     * Mark a suggested report as a separate incident so the suggestion stops
     * appearing on both incident pages.
     */
    public function dismissDuplicate(int $duplicateId): void
    {
        Gate::authorize('updateStatus', $this->incident);

        $other = EmergencyIncident::findOrFail($duplicateId);
        Gate::authorize('updateStatus', $other);

        app(DuplicateIncidentService::class)->dismiss($this->incident, $other, auth()->user());

        $this->incident->recordUpdate(
            'note',
            "Report #{$other->id} reviewed and kept as a separate incident.",
            auth()->user()
        );

        session()->flash('status', "Report #{$other->id} marked as a separate incident.");
        $this->incident->refresh();
    }

    public function render(): View
    {
        $this->incident->load([
            'incidentType',
            'barangay',
            'reporter',
            'verifier',
            'incidentUpdates.actor',
            'dispatches.volunteerResponder.user',
            'agencySupports.partnerAgency',
            'agencySupports.notification',
            'duplicateOf',
            'duplicates.reporter',
        ]);

        $candidates = collect();
        if ($this->incident->status === EmergencyIncident::STATUS_VERIFIED) {
            $matcher = app(ResponderMatchingService::class);
            $assigned = $matcher->alreadyAssignedIds($this->incident);

            $candidates = $matcher->findCandidates($this->incident)
                ->reject(fn ($responder) => $assigned->contains($responder->id))
                ->values();
        }

        $duplicates = app(DuplicateIncidentService::class)
            ->findPossibleDuplicates($this->incident);

        $agencies = PartnerAgency::orderBy('name')->get();
        $suggestedTypes = app(AgencySupportService::class)->suggestedAgencyTypes($this->incident);

        return view('livewire.incidents.detail', [
            'incident' => $this->incident,
            'agencies' => $agencies,
            'suggestedAgencies' => $agencies->whereIn('type', $suggestedTypes),
            'otherAgencies' => $agencies->whereNotIn('type', $suggestedTypes),
            'candidates' => $candidates,
            'duplicates' => $duplicates,
        ]);
    }
}
