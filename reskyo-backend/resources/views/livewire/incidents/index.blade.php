<div>
    <div class="rk-page-head">
        <div>
            <h1 class="rk-page-title">Incident Management</h1>
            <p class="rk-page-sub">All reported incidents with verification and dispatch workflow.</p>
        </div>
        <div class="rk-gap">
            <a href="{{ route('map') }}" class="rk-btn rk-btn-secondary">Open live map</a>
        </div>
    </div>

    <div class="rk-toolbar">
        <div class="rk-field">
            <label>Search</label>
            <input type="text" class="rk-input" placeholder="Description or ID" wire:model.live.debounce.300ms="search">
        </div>
        <div class="rk-field">
            <label>Status</label>
            <select class="rk-select" wire:model.live="status">
                <option value="">All statuses</option>
                @foreach ($statuses as $value => $info)
                    <option value="{{ $value }}">{{ $info['label'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="rk-field">
            <label>Type</label>
            <select class="rk-select" wire:model.live="type">
                <option value="">All types</option>
                @foreach ($types as $t)
                    <option value="{{ $t->id }}">{{ $t->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="rk-field">
            <label>Barangay</label>
            <select class="rk-select" wire:model.live="barangayId">
                <option value="">All barangays</option>
                @foreach ($barangays as $b)
                    <option value="{{ $b->id }}">{{ $b->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="rk-field">
            <label>From</label>
            <input type="date" class="rk-input" wire:model.live="dateFrom">
        </div>
        <div class="rk-field">
            <label>To</label>
            <input type="date" class="rk-input" wire:model.live="dateTo">
        </div>
        <button type="button" class="rk-btn rk-btn-outline" wire:click="resetFilters">Reset</button>
    </div>

    <div class="rk-card">
        <div class="rk-table-wrap">
            <table class="rk-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Description</th>
                        <th>Type</th>
                        <th>Barangay</th>
                        <th>Prone zone</th>
                        <th>Reporter</th>
                        <th>Status</th>
                        <th>AI urgency</th>
                        <th>Reported</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($incidents as $incident)
                        <tr>
                            <td class="rk-monospace">#{{ $incident->id }}</td>
                            <td>
                                <div class="rk-cell-title" style="max-width:280px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ Str::limit($incident->description, 60) }}</div>
                                <div class="rk-cell-sub">{{ $incident->client_reference ? 'Ref: '.Str::limit($incident->client_reference, 12) : '' }}</div>
                            </td>
                            <td>
                                <x-status-badge :status="$incident->incidentType?->slug ?? 'other'" type="incident-type" />
                            </td>
                            <td>{{ $incident->barangay?->name ?? '—' }}</td>
                            <td>
                                @if ($incident->proneArea)
                                    <div class="rk-cell-title">{{ $incident->proneArea->name }}</div>
                                    <div class="rk-cell-sub">
                                        <x-status-badge :status="$incident->proneArea->incidentType?->slug ?? 'other'" type="incident-type" />
                                    </div>
                                @else
                                    <span class="rk-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <div>{{ $incident->reporter?->name ?? '—' }}</div>
                                <span class="rk-badge rk-badge-{{ $incident->sourceColor() }}">{{ $incident->sourceLabel() }}</span>
                            </td>
                            <td><x-status-badge :status="$incident->status" type="resident" /></td>
                            <td>
                                @if ($incident->hasAiAssessment())
                                    <span class="rk-badge rk-badge-{{ $incident->aiUrgencyColor() }}">{{ $incident->aiUrgencyLabel() }}</span>
                                    <div class="rk-cell-sub">{{ number_format($incident->ai_confidence, 0) }}% confidence</div>
                                @else
                                    <span class="rk-muted">—</span>
                                @endif
                            </td>
                            <td><span class="rk-muted">{{ $incident->created_at->format('M j, H:i') }}</span></td>
                            <td>
                                <div class="rk-cell-actions">
                                    <a href="{{ route('incidents.show', $incident) }}" class="rk-btn-text">View</a>
                                    @if ($incident->status === \App\Models\EmergencyIncident::STATUS_PENDING_VERIFICATION)
                                        <button type="button" class="rk-btn-text rk-btn-text-danger" wire:click="verify({{ $incident->id }})" wire:confirm="Verify this incident? You can choose responders on the incident page.">Verify</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="rk-empty">No incidents match the current filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($incidents->hasPages())
            <div class="rk-pagination">
                {{ $incidents->links() }}
            </div>
        @endif
    </div>
</div>
