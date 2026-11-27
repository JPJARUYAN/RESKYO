<?php

namespace App\Livewire\Reports;

use App\Models\EmergencyIncident;
use App\Models\IncidentType;
use App\Support\StatusCatalog;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Index extends Component
{
    public string $dateFrom = '';

    public string $dateTo = '';

    public string $type = '';

    public function mount(): void
    {
        $this->dateFrom = now()->startOfMonth()->format('Y-m-d');
        $this->dateTo = now()->format('Y-m-d');
    }

    public function render(): View
    {
        $query = EmergencyIncident::with(['incidentType', 'barangay'])
            ->when($this->dateFrom !== '', fn ($q) => $q->whereDate('created_at', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn ($q) => $q->whereDate('created_at', '<=', $this->dateTo))
            ->when($this->type !== '', fn ($q) => $q->where('incident_type_id', $this->type));

        $all = $query->get();

        $resolvedCount = $all->where('status', EmergencyIncident::STATUS_RESOLVED)->count();

        $avgResponseMinutes = $all
            ->filter(fn (EmergencyIncident $i) => $i->verified_at !== null)
            ->map(fn (EmergencyIncident $i) => max(0, $i->created_at->diffInMinutes($i->verified_at)))
            ->avg();

        return view('livewire.reports.index', [
            'types' => IncidentType::orderBy('name')->get(),
            'incidents' => $all,
            'resolvedCount' => $resolvedCount,
            'avgResponseMinutes' => $avgResponseMinutes !== null ? round($avgResponseMinutes) : null,
            'byStatus' => $all->groupBy('status')->map->count(),
            'byType' => $all->groupBy(fn (EmergencyIncident $i) => $i->incidentType?->slug ?? 'other')->map->count(),
            'byBarangay' => $all->groupBy(fn (EmergencyIncident $i) => $i->barangay?->name ?? 'Unknown')
                ->map->count()
                ->sortDesc()
                ->take(5),
            'perDay' => $all->groupBy(fn (EmergencyIncident $i) => $i->created_at->format('Y-m-d'))->map->count()->sortKeys(),
            'statuses' => StatusCatalog::RESIDENT_STATUSES,
        ]);
    }
}
