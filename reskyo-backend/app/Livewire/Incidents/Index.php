<?php

namespace App\Livewire\Incidents;

use App\Events\IncidentStatusChanged;
use App\Models\Barangay;
use App\Models\EmergencyIncident;
use App\Models\IncidentType;
use App\Support\StatusCatalog;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public string $status = '';

    public string $type = '';

    public string $barangayId = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    protected $queryString = ['search', 'status', 'type', 'barangayId', 'dateFrom', 'dateTo'];

    public function updatedDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatedDateTo(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'status', 'type', 'barangayId', 'dateFrom', 'dateTo']);
        $this->resetPage();
    }

    /**
     * Chapter II 2.5.1.6: verify a pending incident. Verification only marks
     * the report as genuine — the operator then selects responders from the
     * ranked candidate list on the incident page (2.5.1.8).
     */
    public function verify(int $incidentId): void
    {
        $incident = EmergencyIncident::findOrFail($incidentId);

        Gate::authorize('verify', $incident);

        $previous = $incident->status;

        $incident->forceFill([
            'status' => EmergencyIncident::STATUS_VERIFIED,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ])->save();

        event(new IncidentStatusChanged($incident->fresh(), $previous));

        $incident->recordUpdate(
            'incident_verified',
            'Incident verified. Open the incident to select nearby responders.',
            auth()->user()
        );

        session()->flash('status', "Incident #{$incident->id} verified — open it to dispatch responders.");
    }

    public function render(): View
    {
        $query = EmergencyIncident::query()
            ->with(['incidentType', 'barangay', 'reporter', 'proneArea.incidentType'])
            ->when($this->search !== '', fn ($q) => $q->where(function ($q) {
                $q->where('description', 'like', '%'.$this->search.'%')
                    ->orWhere('id', 'like', '%'.$this->search.'%');
            }))
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->type !== '', fn ($q) => $q->where('incident_type_id', $this->type))
            ->when($this->barangayId !== '', fn ($q) => $q->where('barangay_id', $this->barangayId))
            ->when($this->dateFrom !== '', fn ($q) => $q->whereDate('created_at', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn ($q) => $q->whereDate('created_at', '<=', $this->dateTo));

        return view('livewire.incidents.index', [
            'incidents' => $query->latest('created_at')->paginate(15),
            'types' => IncidentType::orderBy('name')->get(),
            'barangays' => Barangay::orderBy('name')->get(),
            'statuses' => StatusCatalog::RESIDENT_STATUSES,
        ]);
    }
}
