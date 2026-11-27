<div wire:poll.10s>
    <div class="rk-page-head">
        <div>
            <h1 class="rk-page-title">Dispatch Board</h1>
            <p class="rk-page-sub">Verified reports awaiting assignment and live responder activity — auto-refreshes every 10 seconds.</p>
        </div>
        <span class="rk-badge rk-badge-green"><span class="rk-live-dot"></span> Live</span>
    </div>

    @if ($activeIncidents->isEmpty())
        <div class="rk-card">
            <div class="rk-empty">No active dispatches. Verify an incident to dispatch responders.</div>
        </div>
    @endif

    @foreach ($activeIncidents as $incident)
        <div class="rk-card rk-dispatch-card">
            <div class="rk-card-head">
                <div>
                    <h3>
                        <a href="{{ route('incidents.show', $incident->id) }}">Incident #{{ $incident->id }}</a>
                        <span class="rk-muted">· {{ $incident->incidentType?->name ?? 'Incident' }}</span>
                    </h3>
                    <div class="rk-cell-sub">{{ $incident->barangay?->name ?? '—' }} · {{ $incident->latitude }}, {{ $incident->longitude }}</div>
                </div>
                <div class="rk-gap">
                    <x-status-badge :status="$incident->status" type="resident" />
                    @if ($incident->status !== \App\Models\EmergencyIncident::STATUS_RESOLVED)
                        <button type="button" class="rk-btn rk-btn-primary" wire:click="resolve({{ $incident->id }})"
                            wire:confirm="Mark incident #{{ $incident->id }} as resolved?">Resolve incident</button>
                    @endif
                </div>
            </div>

            <div class="rk-monitor-list">
                @if ($incident->status === \App\Models\EmergencyIncident::STATUS_VERIFIED && $incident->dispatches->isEmpty())
                    <div class="rk-empty">
                        Report verified but nobody has been dispatched yet.
                        <a href="{{ route('incidents.show', $incident->id) }}">Open the incident</a> to review the ranked nearby responders.
                    </div>
                @endif
                @forelse ($incident->dispatches as $dispatch)
                    <div class="rk-monitor-responder">
                        <div>
                            <div class="rk-cell-title">{{ $dispatch->volunteerResponder?->user?->name ?? 'Responder #'.$dispatch->volunteer_responder_id }}</div>
                            <div class="rk-cell-sub">
                                {{ $dispatch->volunteerResponder?->phone }}
                                @if ($dispatch->assigned_at)
                                    · assigned {{ $dispatch->assigned_at->diffForHumans() }}
                                @endif
                            </div>
                        </div>
                        <div class="rk-gap">
                            <x-status-badge :status="$dispatch->status" type="dispatch" />
                            @if (! in_array($dispatch->status, [\App\Models\Dispatch::STATUS_DECLINED, \App\Models\Dispatch::STATUS_INCIDENT_COMPLETED], true))
                                <select class="rk-select rk-select-sm" wire:change="updateStatus({{ $dispatch->id }}, $event.target.value)">
                                    <option value="">Update status…</option>
                                    @foreach (\App\Models\Dispatch::statuses() as $status)
                                        <option value="{{ $status }}" @selected($dispatch->status === $status)>{{ \App\Support\StatusCatalog::dispatch($status)['label'] }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>
                    </div>
                @empty
                    @if ($incident->status !== \App\Models\EmergencyIncident::STATUS_VERIFIED)
                        <div class="rk-empty">No responders on this incident yet.</div>
                    @endif
                @endforelse
            </div>

            @if ($incident->status !== \App\Models\EmergencyIncident::STATUS_RESOLVED)
                <div class="rk-form" style="border-top:1px solid var(--rk-border);margin-top:12px;padding-top:12px;">
                    @if ($incidentForDispatch === $incident->id)
                        @if ($rankedCandidates->isEmpty())
                            <div class="rk-empty">
                                No nearby available responders right now. Try again once a volunteer becomes available.
                            </div>
                        @else
                            <label class="rk-field">
                                <span>Nearest available responders (ranked by distance)</span>
                                <select class="rk-select" wire:model="responderId">
                                    <option value="">Select responder…</option>
                                    @foreach ($rankedCandidates as $responder)
                                        <option value="{{ $responder->id }}">
                                            {{ number_format((float) ($responder->distance_km ?? 0), 2) }} km ·
                                            {{ $responder->user?->name ?? 'Responder #'.$responder->id }}
                                            ({{ $responder->phone ?? $responder->user?->phone ?? 'no contact' }})
                                        </option>
                                    @endforeach
                                </select>
                            </label>
                        @endif
                        @error('responderId') <span class="rk-field-err">{{ $message }}</span> @enderror
                        <div class="rk-gap">
                            <button type="button" class="rk-btn rk-btn-primary" wire:click="dispatchResponder"
                                @disabled($rankedCandidates->isEmpty())>Dispatch</button>
                            <button type="button" class="rk-btn rk-btn-ghost" wire:click="closeManualDispatch">Cancel</button>
                        </div>
                    @else
                        <button type="button" class="rk-btn rk-btn-ghost" wire:click="openManualDispatch({{ $incident->id }})">+ Dispatch another responder</button>
                    @endif
                </div>
            @endif
        </div>
    @endforeach

    @if ($recentResolved->isNotEmpty())
        <div class="rk-card" style="margin-top:18px;">
            <div class="rk-card-head"><h3>Recently resolved</h3></div>
            <ul class="rk-timeline rk-timeline-compact">
                @foreach ($recentResolved as $resolved)
                    <li class="rk-timeline-item green">
                        <span class="rk-timeline-dot"></span>
                        <div class="rk-timeline-meta">#{{ $resolved->id }} · {{ $resolved->incidentType?->name }} · {{ $resolved->updated_at->diffForHumans() }}</div>
                        <div class="rk-timeline-title">Incident resolved</div>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
