<div wire:poll.10s>
    <div class="rk-page-head">
        <div>
            <h1 class="rk-page-title">Incident & Responder Monitoring</h1>
            <p class="rk-page-sub">Live status of active incidents and volunteer responders.</p>
        </div>
        <span class="rk-badge rk-badge-green"><span class="rk-live-dot"></span> Live</span>
    </div>

    <div class="rk-stat-grid rk-stat-grid-4">
        <div class="rk-stat-card">
            <div class="rk-stat-value">{{ $activeIncidents->count() }}</div>
            <div class="rk-stat-label">Active Incidents</div>
        </div>
        <div class="rk-stat-card">
            <div class="rk-stat-value">{{ $availableCount }}</div>
            <div class="rk-stat-label">Available</div>
        </div>
        <div class="rk-stat-card">
            <div class="rk-stat-value">{{ $respondingCount }}</div>
            <div class="rk-stat-label">Currently Responding</div>
        </div>
        <div class="rk-stat-card">
            <div class="rk-stat-value">{{ $unavailableCount }}</div>
            <div class="rk-stat-label">Unavailable</div>
        </div>
    </div>

    {{-- Active Incidents Section --}}
    <div class="rk-card" style="margin-bottom: 1.5rem;">
        <div class="rk-card-head">
            <h3>Active Incidents</h3>
        </div>
        @if ($activeIncidents->isEmpty())
            <div class="rk-empty">No active incidents.</div>
        @else
            <div class="rk-table-wrap">
                <table class="rk-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Type</th>
                            <th>Barangay</th>
                            <th>Status</th>
                            <th>Responders</th>
                            <th>Reported</th>
                            <th>Elapsed</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($activeIncidents as $incident)
                            <tr>
                                <td>#{{ $incident->id }}</td>
                                <td>{{ $incident->incidentType?->name ?? '—' }}</td>
                                <td>{{ $incident->barangay?->name ?? '—' }}</td>
                                <td><x-status-badge :status="$incident->status" type="resident" /></td>
                                <td>
                                    @forelse ($incident->dispatches as $dispatch)
                                        <span class="rk-badge rk-badge-blue" style="margin: 1px;">
                                            {{ $dispatch->volunteerResponder->user->name ?? '—' }}
                                            (<x-status-badge :status="$dispatch->status" type="dispatch" />)
                                        </span>
                                    @empty
                                        <span class="rk-muted">Unassigned</span>
                                    @endforelse
                                </td>
                                <td>{{ $incident->created_at->diffForHumans() }}</td>
                                <td>{{ $incident->created_at->diff(now())->h }}h {{ $incident->created_at->diff(now())->i }}m</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Responder Cards Section --}}
    <div class="rk-page-head" style="margin-top: 0.5rem;">
        <div>
            <h3 class="rk-page-title" style="font-size: 1rem;">Responder Status</h3>
        </div>
    </div>
    <div class="rk-monitor-grid">
        @forelse ($responders as $responder)
            <div class="rk-monitor-card">
                <div class="rk-monitor-top">
                    <div class="rk-monitor-avatar">{{ strtoupper(substr($responder->user->name, 0, 1)) }}</div>
                    <div>
                        <div class="rk-monitor-name">{{ $responder->user->name }}</div>
                        <div class="rk-cell-sub">{{ $responder->assignedBarangay?->name ?? 'Unassigned' }}</div>
                    </div>
                </div>
                <div class="rk-monitor-meta">
                    <x-status-badge :status="$responder->availability_status" type="availability" />
                    @if ($responder->current_latitude)
                        <span class="rk-badge rk-badge-blue">
                            <span class="rk-live-dot"></span>
                            {{ round($responder->current_latitude, 5) }}, {{ round($responder->current_longitude, 5) }}
                        </span>
                    @else
                        <span class="rk-badge rk-badge-grey">No location</span>
                    @endif
                </div>
                <div class="rk-cell-sub">Last update: {{ $responder->updated_at->diffForHumans() }}</div>
                <div class="rk-cell-sub">
                    GPS ping: {{ $responder->latestLocation?->captured_at?->diffForHumans() ?? 'never' }}
                    @if ($responder->vehicle)
                        · Vehicle: {{ $responder->vehicle->displayName() }}
                    @endif
                </div>
                @if (is_array($responder->skills) && count($responder->skills))
                    <div class="rk-chip-row">
                        @foreach (array_slice($responder->skills, 0, 4) as $skill)
                            <span class="rk-chip">{{ $skill }}</span>
                        @endforeach
                    </div>
                @endif
            </div>
        @empty
            <div class="rk-card">
                <div class="rk-empty">No active responders to monitor.</div>
            </div>
        @endforelse
    </div>
</div>
