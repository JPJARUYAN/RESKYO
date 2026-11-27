<?php

namespace App\Livewire;

use App\Models\Dispatch;
use App\Models\EmergencyIncident;
use App\Models\VolunteerResponder;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Dashboard extends Component
{
    public string $dateFrom = '';

    public string $dateTo = '';

    protected $queryString = ['dateFrom', 'dateTo'];

    public function resetFilters(): void
    {
        $this->reset(['dateFrom', 'dateTo']);
    }

    /**
     * Mark one pending report as reviewed. The dashboard banner and sound keep
     * repeating until every pending report has been acknowledged.
     */
    public function acknowledge(int $incidentId): void
    {
        $incident = EmergencyIncident::findOrFail($incidentId);
        Gate::authorize('updateStatus', $incident);

        if ($incident->acknowledged_at !== null) {
            return;
        }

        $incident->forceFill([
            'acknowledged_at' => now(),
            'acknowledged_by' => auth()->id(),
        ])->save();

        $incident->recordUpdate(
            'incident_acknowledged',
            'Incident reviewed and acknowledged by '.auth()->user()->name.'.',
            auth()->user()
        );

        session()->flash('status', "Incident #{$incident->id} acknowledged.");
    }

    public function acknowledgeAll(): void
    {
        $incidents = EmergencyIncident::where('status', EmergencyIncident::STATUS_PENDING_VERIFICATION)
            ->whereNull('acknowledged_at')
            ->get();

        foreach ($incidents as $incident) {
            Gate::authorize('updateStatus', $incident);

            $incident->forceFill([
                'acknowledged_at' => now(),
                'acknowledged_by' => auth()->id(),
            ])->save();

            $incident->recordUpdate(
                'incident_acknowledged',
                'Incident reviewed and acknowledged by '.auth()->user()->name.'.',
                auth()->user()
            );
        }

        session()->flash('status', $incidents->count().' pending incident(s) acknowledged.');
    }

    public function render(): View
    {
        $from = $this->dateFrom !== '' ? $this->dateFrom.' 00:00:00' : null;
        $to = $this->dateTo !== '' ? $this->dateTo.' 23:59:59' : null;

        $pendingAlerts = EmergencyIncident::with(['incidentType', 'barangay'])
            ->where('status', EmergencyIncident::STATUS_PENDING_VERIFICATION)
            ->whereNull('acknowledged_at')
            ->latest('created_at')
            ->limit(10)
            ->get();

        $pendingAlertCount = EmergencyIncident::where('status', EmergencyIncident::STATUS_PENDING_VERIFICATION)
            ->whereNull('acknowledged_at')
            ->count();

        $activeIncidents = EmergencyIncident::whereIn('status', [
            EmergencyIncident::STATUS_PENDING_VERIFICATION,
            EmergencyIncident::STATUS_VERIFIED,
            EmergencyIncident::STATUS_DISPATCHED,
            EmergencyIncident::STATUS_ONGOING,
        ])
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to))
            ->count();

        $availableResponders = VolunteerResponder::approved()
            ->where('availability_status', VolunteerResponder::AVAILABILITY_AVAILABLE)
            ->whereHas('user', fn ($q) => $q->active())
            ->count();

        $ongoingOperations = Dispatch::whereIn('status', [
            Dispatch::STATUS_ACCEPTED,
            Dispatch::STATUS_EN_ROUTE,
            Dispatch::STATUS_ARRIVED_ON_SCENE,
            Dispatch::STATUS_OPERATION_ONGOING,
        ])
            ->when($from, fn ($q) => $q->where('assigned_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('assigned_at', '<=', $to))
            ->count();

        $resolved = EmergencyIncident::where('status', EmergencyIncident::STATUS_RESOLVED)
            ->when($from, fn ($q) => $q->where('updated_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('updated_at', '<=', $to))
            ->when($from === null && $to === null, fn ($q) => $q->whereDate('updated_at', today()))
            ->count();

        $days = collect(range(13, 0))->map(fn (int $d) => now()->subDays($d)->toDateString());
        $trendFrom = $from ?? $days->first().' 00:00:00';

        $trend = EmergencyIncident::selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->where('created_at', '>=', $trendFrom)
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to))
            ->groupByRaw('DATE(created_at)')
            ->pluck('total', 'day');

        $chartLabels = $days->map(fn (string $d) => \Carbon\Carbon::parse($d)->format('M j'));
        $chartData = $days->map(fn (string $d) => (int) ($trend[$d] ?? 0));

        $recentIncidents = EmergencyIncident::with(['incidentType', 'barangay'])
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to))
            ->latest()
            ->limit(8)
            ->get();

        $rangeActive = $this->dateFrom !== '' || $this->dateTo !== '';
        $rangeLabel = $this->dateFrom !== '' && $this->dateTo !== ''
            ? $this->dateFrom.' – '.$this->dateTo
            : ($this->dateFrom !== '' ? 'from '.$this->dateFrom
            : ($this->dateTo !== '' ? 'until '.$this->dateTo : 'last 14 days'));

        return view('livewire.dashboard', [
            'activeIncidents' => $activeIncidents,
            'availableResponders' => $availableResponders,
            'ongoingOperations' => $ongoingOperations,
            'resolved' => $resolved,
            'chartLabels' => $chartLabels,
            'chartData' => $chartData,
            'recentIncidents' => $recentIncidents,
            'pendingAlerts' => $pendingAlerts,
            'pendingAlertCount' => $pendingAlertCount,
            'latestAlertId' => (int) ($pendingAlerts->max('id') ?? 0),
            'rangeActive' => $rangeActive,
            'rangeLabel' => trim($rangeLabel),
        ]);
    }
}