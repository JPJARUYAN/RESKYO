<?php

namespace App\Livewire\Monitoring;

use App\Models\EmergencyIncident;
use App\Models\VolunteerResponder;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Index extends Component
{
    public function render(): View
    {
        $responders = VolunteerResponder::with(['user', 'assignedBarangay', 'vehicle', 'latestLocation'])
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->orderByDesc('updated_at')
            ->get();

        $activeIncidents = EmergencyIncident::with(['incidentType', 'barangay', 'dispatches.volunteerResponder.user'])
            ->whereIn('status', [
                EmergencyIncident::STATUS_DISPATCHED,
                EmergencyIncident::STATUS_ONGOING,
            ])
            ->withCount('dispatches')
            ->latest()
            ->get();

        return view('livewire.monitoring.index', [
            'responders' => $responders,
            'activeIncidents' => $activeIncidents,
            'availableCount' => $responders->where('availability_status', VolunteerResponder::AVAILABILITY_AVAILABLE)->count(),
            'respondingCount' => $responders->where('availability_status', VolunteerResponder::AVAILABILITY_CURRENTLY_RESPONDING)->count(),
            'unavailableCount' => $responders->where('availability_status', VolunteerResponder::AVAILABILITY_UNAVAILABLE)->count(),
        ]);
    }
}
