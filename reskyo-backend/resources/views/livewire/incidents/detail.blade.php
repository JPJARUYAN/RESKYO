<div>
    <div class="rk-page-head">
        <div>
            <a href="{{ route('incidents.index') }}" class="rk-btn-text" style="margin-left:-6px;">&larr; Back to incidents</a>
            <h1 class="rk-page-title" style="margin-top:6px;">Incident #{{ $incident->id }}</h1>
            <p class="rk-page-sub">Reported {{ $incident->reported_at?->diffForHumans() }}</p>
        </div>
        <div class="rk-gap">
            <x-status-badge :status="$incident->status" type="resident" />
            @if ($incident->status === \App\Models\EmergencyIncident::STATUS_PENDING_VERIFICATION)
                <button type="button" class="rk-btn rk-btn-primary" wire:click="verify" wire:confirm="Verify this incident? You can choose the responders to dispatch afterwards.">Verify report</button>
            @endif
            @if ($incident->acknowledged_at === null)
                <button type="button" class="rk-btn rk-btn-secondary" wire:click="acknowledge">Acknowledge</button>
            @else
                <span class="rk-badge rk-badge-green" title="Acknowledged {{ $incident->acknowledged_at->format('M j, Y H:i') }}">
                    Acknowledged
                </span>
            @endif
        </div>
    </div>

    @if ($incident->duplicate_of_id)
        <div class="rk-card rk-duplicate-banner" style="margin-bottom:16px;">
            <span class="rk-badge rk-badge-grey">Duplicate</span>
            <span>
                This report was merged into
                <a href="{{ route('incidents.show', $incident->duplicate_of_id) }}">incident #{{ $incident->duplicate_of_id }}</a>.
                It stays visible here for the audit trail but is no longer in the active queue.
            </span>
        </div>
    @endif

    <div class="rk-detail-grid">
        <div>
            <div class="rk-card">
                @if ($incident->photo)
                    <img src="{{ asset('storage/'.$incident->photo) }}" alt="Incident photo" class="rk-photo rk-photo-zoom" onclick="openRkPhoto(this.src)" role="button" tabindex="0" aria-label="View full photo">
                @else
                    <div class="rk-photo-placeholder">No photo attached</div>
                @endif
                <h3>Description</h3>
                <p>{{ $incident->description }}</p>
            </div>

            <div class="rk-card">
                <div class="rk-card-head">
                    <h3>AI Initial Assessment</h3>
                    <span class="rk-badge rk-badge-grey" title="Preliminary suggestion only. CDRRMO verification is still required.">
                        Preliminary &middot; not verified
                    </span>
                </div>

                @if ($incident->ai_status === \App\Models\EmergencyIncident::AI_QUEUED)
                    <p class="rk-muted">Assessment queued. Refresh in a moment to see the result.</p>
                @elseif ($incident->hasAiAssessment())
                    <dl class="rk-kv">
                        <dt>Classification</dt>
                        <dd>
                            {{ $incident->aiCategoryLabel() }}
                            <span class="rk-muted">&middot; {{ number_format($incident->ai_confidence, 0) }}% confidence</span>
                        </dd>
                        <dt>Urgency</dt>
                        <dd>
                            <span class="rk-badge rk-badge-{{ $incident->aiUrgencyColor() }}">
                                {{ $incident->aiUrgencyLabel() }}
                            </span>
                        </dd>
                        <dt>Extracted location</dt>
                        <dd>{{ $incident->ai_extracted_location ?? '—' }}</dd>
                    </dl>
                    <p>{{ $incident->ai_summary }}</p>
                    <p class="rk-cell-sub" style="margin-bottom:10px;">
                        Generated {{ $incident->ai_assessed_at?->format('M j, Y H:i') }}
                        via {{ $incident->ai_provider === \App\Services\AiAssessmentService::PROVIDER_OPENAI ? 'the AI vision model' : 'the preliminary text model' }}.
                        This supports — but does not replace — CDRRMO review and verification.
                    </p>
                @else
                    <p class="rk-muted">No assessment has been generated for this report yet.</p>
                @endif

                <button type="button" class="rk-btn rk-btn-secondary" wire:click="runAiAssessment" wire:loading.attr="disabled">
                    {{ $incident->hasAiAssessment() ? 'Re-run AI assessment' : 'Run AI assessment' }}
                </button>
            </div>

            <div class="rk-card">
                <div class="rk-card-head">
                    <h3>Response timeline</h3>
                </div>
                <ul class="rk-timeline">
                    @forelse ($incident->incidentUpdates as $update)
                        @php
                            $accent = str_contains($update->event_type, 'declined') ? 'grey'
                                : (str_contains($update->event_type, 'accepted') ? 'blue'
                                : (str_contains($update->event_type, 'en_route') ? 'purple'
                                : (str_contains($update->event_type, 'arrived') ? 'teal'
                                : (str_contains($update->event_type, 'completed') || str_contains($update->event_type, 'resolved') ? 'green'
                                : (str_contains($update->event_type, 'verified') || str_contains($update->event_type, 'dispatched') ? 'blue'
                                : 'amber')))));
                        @endphp
                        <li class="rk-timeline-item {{ $accent }}">
                            <span class="rk-timeline-dot"></span>
                            <div class="rk-timeline-meta">{{ $update->created_at->format('M j, Y H:i') }} · {{ $update->actor?->name ?? ucfirst($update->actor_role) }}</div>
                            <div class="rk-timeline-title">{{ ucwords(str_replace('_', ' ', $update->event_type)) }}</div>
                            @if ($update->message)
                                <div class="rk-timeline-msg">{{ $update->message }}</div>
                            @endif
                        </li>
                    @empty
                        <li class="rk-empty">No timeline entries yet.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div>
            <div class="rk-card">
                <div class="rk-card-head"><h3>Details</h3></div>
                <dl class="rk-kv">
                    <dt>Type</dt><dd><x-status-badge :status="$incident->incidentType?->slug ?? 'other'" type="incident-type" /></dd>
                    <dt>Source</dt>
                    <dd>
                        <span class="rk-badge rk-badge-{{ $incident->sourceColor() }}">{{ $incident->sourceLabel() }}</span>
                        @if ($incident->source_reference)
                            <div class="rk-cell-sub rk-monospace">{{ $incident->source_reference }}</div>
                        @endif
                    </dd>
                    <dt>Barangay</dt><dd>{{ $incident->barangay?->name ?? '—' }}</dd>
                    <dt>Reporter</dt>
                    <dd>
                        {{ $incident->reporter?->name ?? '—' }}
                        @if ($incident->reporter?->role)
                            <span class="rk-muted">&middot; {{ str($incident->reporter->role)->headline() }}</span>
                        @endif
                    </dd>
                    <dt>Verified by</dt><dd>{{ $incident->verifier?->name ?? '-' }}</dd>
                    <dt>Acknowledged by</dt><dd>{{ $incident->acknowledger?->name ?? '-' }}</dd>
                    <dt>Coordinates</dt><dd class="rk-monospace">{{ $incident->latitude }}, {{ $incident->longitude }}</dd>
                    <dt>Client ref</dt><dd class="rk-monospace">{{ $incident->client_reference ?? '—' }}</dd>
                    @if ($incident->duplicates->isNotEmpty())
                        <dt>Duplicates merged</dt>
                        <dd>
                            @foreach ($incident->duplicates as $merged)
                                <a href="{{ route('incidents.show', $merged->id) }}">#{{ $merged->id }}</a>@if (! $loop->last), @endif
                            @endforeach
                        </dd>
                    @endif
                </dl>
            </div>

            <div class="rk-card">
                <div class="rk-card-head"><h3>Dispatched responders</h3></div>
                @forelse ($incident->dispatches as $dispatch)
                    <div class="rk-monitor-responder">
                        <div>
                            <div class="rk-cell-title">{{ $dispatch->volunteerResponder?->user?->name ?? 'Responder #'.$dispatch->volunteer_responder_id }}</div>
                            <div class="rk-cell-sub">{{ $dispatch->volunteerResponder?->phone }}</div>
                        </div>
                        <x-status-badge :status="$dispatch->status" type="dispatch" />
                    </div>
                @empty
                    <div class="rk-empty">No responders dispatched yet.</div>
                @endforelse
            </div>

            <div class="rk-card">
                <div class="rk-card-head">
                    <div>
                        <h3>External support</h3>
                        <div class="rk-cell-sub">Send a geotagged request to a partner agency by SMS — no individual responder needed.</div>
                    </div>
                </div>

                @if ($incident->agencySupports->isEmpty())
                    <div class="rk-empty">No partner-agency support requested yet.</div>
                @else
                    <div class="rk-monitor-list">
                        @foreach ($incident->agencySupports as $support)
                            <div class="rk-monitor-responder">
                                <div>
                                    <div class="rk-cell-title">
                                        {{ $support->partnerAgency?->name ?? 'Agency #'.$support->partner_agency_id }}
                                        <span class="rk-muted">&middot; {{ $support->support_type ? \Illuminate\Support\Str::headline($support->support_type) : 'Assistance' }}</span>
                                    </div>
                                    <div class="rk-cell-sub">{{ $support->partnerAgency?->contact_phone ?? 'No contact number on file' }}</div>
                                    <div class="rk-cell-sub">
                                        @if ($support->delivery_status === 'sent')
                                            SMS sent {{ $support->notified_at?->diffForHumans() ?? 'just now' }}
                                        @elseif ($support->delivery_status === 'failed')
                                            Not delivered: {{ $support->delivery_error ?? 'unknown error' }}
                                        @else
                                            Queued for delivery
                                        @endif
                                    </div>
                                </div>
                                @php
                                    $supportColor = match ($support->delivery_status) {
                                        'sent' => 'green',
                                        'failed' => 'red',
                                        default => 'amber',
                                    };
                                @endphp
                                <span class="rk-badge rk-badge-{{ $supportColor }}">{{ ucfirst($support->delivery_status) }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($agencies->isEmpty())
                    <div class="rk-empty">Add partner agencies first from the Agencies page.</div>
                @else
                    <div class="rk-form" style="border-top:1px solid var(--rk-border);margin-top:12px;padding-top:12px;">
                        <div class="rk-field">
                            <label for="support-agency">Partner agency</label>
                            <select id="support-agency" class="rk-select" wire:model="agencyId">
                                <option value="">Select agency…</option>
                                @if ($suggestedAgencies->isNotEmpty())
                                    <optgroup label="Recommended for this incident">
                                        @foreach ($suggestedAgencies as $agency)
                                            <option value="{{ $agency->id }}">{{ $agency->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                                @if ($otherAgencies->isNotEmpty())
                                    <optgroup label="Other agencies">
                                        @foreach ($otherAgencies as $agency)
                                            <option value="{{ $agency->id }}">{{ $agency->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            </select>
                            @error('agencyId') <span class="rk-field-err">{{ $message }}</span> @enderror
                        </div>
                        <div class="rk-field">
                            <label for="support-type">Support needed</label>
                            <input id="support-type" type="text" class="rk-input" wire:model="supportType"
                                placeholder="Fire suppression, traffic control, medical backup…">
                            @error('supportType') <span class="rk-field-err">{{ $message }}</span> @enderror
                        </div>
                        <button type="button" class="rk-btn rk-btn-primary" wire:click="requestSupport">
                            Send support request
                        </button>
                    </div>
                @endif
            </div>

        </div>
    </div>

    @if ($duplicates->isNotEmpty())
        <div class="rk-card" style="margin-top:18px;">
            <div class="rk-card-head">
                <div>
                    <h3>Possible duplicate reports</h3>
                    <div class="rk-cell-sub">
                        Same incident type, within 500&nbsp;m and 2&nbsp;hours of this report. Merge the extra reports so responders are only dispatched once.
                    </div>
                </div>
                <span class="rk-badge rk-badge-amber">{{ $duplicates->count() }} possible</span>
            </div>

            <div class="rk-candidate-list">
                @foreach ($duplicates as $duplicate)
                    <div class="rk-monitor-responder rk-candidate-row">
                        <div style="min-width:0;">
                            <div class="rk-cell-title">
                                <a href="{{ route('incidents.show', $duplicate->id) }}">Report #{{ $duplicate->id }}</a>
                                &middot; {{ number_format((float) $duplicate->distance_km, 2) }} km away
                                &middot; {{ $duplicate->reported_at?->diffForHumans() }}
                            </div>
                            <div class="rk-cell-sub">
                                {{ $duplicate->reporter?->name ?? 'Unknown reporter' }}
                                @if ($duplicate->barangay?->name)
                                    &middot; {{ $duplicate->barangay->name }}
                                @endif
                                &middot; <x-status-badge :status="$duplicate->status" type="resident" />
                            </div>
                            <div class="rk-cell-sub">{{ \Illuminate\Support\Str::limit($duplicate->description, 140) }}</div>
                        </div>
                        <div class="rk-gap">
                            <button type="button" class="rk-btn rk-btn-primary rk-btn-sm"
                                wire:click="mergeDuplicate({{ $duplicate->id }})"
                                wire:confirm="Merge report #{{ $duplicate->id }} into incident #{{ $incident->id }} as a duplicate?">
                                Merge as duplicate
                            </button>
                            <button type="button" class="rk-btn rk-btn-ghost rk-btn-sm"
                                wire:click="dismissDuplicate({{ $duplicate->id }})">
                                Not a duplicate
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>

            @error('duplicates') <span class="rk-field-err">{{ $message }}</span> @enderror
        </div>
    @endif

    @if ($incident->status === \App\Models\EmergencyIncident::STATUS_VERIFIED)
        <div class="rk-card" style="margin-top:18px;">
            <div class="rk-card-head">
                <div>
                    <h3>Nearest available responders</h3>
                    <div class="rk-cell-sub">Ranked by Haversine distance from the incident. Only responders inside the 3&nbsp;km / same-barangay geofence are shown.</div>
                </div>
                <span class="rk-badge rk-badge-amber">{{ $candidates->count() }} candidate{{ $candidates->count() === 1 ? '' : 's' }}</span>
            </div>

            @if ($candidates->isEmpty())
                <div class="rk-empty">No nearby available responders right now. You can retry once a volunteer becomes available.</div>
            @else
                <div class="rk-candidate-list">
                    @foreach ($candidates as $responder)
                        <label class="rk-monitor-responder rk-candidate-row">
                            <div style="display:flex;align-items:center;gap:12px;min-width:0;">
                                <input type="checkbox" wire:model="selectedResponderIds" value="{{ $responder->id }}">
                                <div style="min-width:0;">
                                    <div class="rk-cell-title">{{ $responder->user?->name ?? 'Responder #'.$responder->id }}</div>
                                    <div class="rk-cell-sub">
                                        {{ $responder->phone ?? 'No contact number' }}
                                        @if ($responder->assignedBarangay?->name)
                                            &middot; {{ $responder->assignedBarangay->name }}
                                        @endif
                                        @if (! empty($responder->skills))
                                            &middot; {{ implode(', ', (array) $responder->skills) }}
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="rk-gap">
                                <span class="rk-badge rk-badge-blue">{{ number_format((float) ($responder->distance_km ?? 0), 2) }} km</span>
                                <x-status-badge :status="$responder->availability_status" type="availability" />
                            </div>
                        </label>
                    @endforeach
                </div>

                @error('selectedResponderIds') <span class="rk-field-err">{{ $message }}</span> @enderror

                <div class="rk-gap" style="margin-top:14px;">
                    <button type="button" class="rk-btn rk-btn-primary" wire:click="dispatchSelected">
                        Dispatch selected
                    </button>
                    <button type="button" class="rk-btn rk-btn-secondary" wire:click="dispatchAllNearby"
                        wire:confirm="Dispatch every nearby available responder to this incident?">
                        Dispatch all nearby
                    </button>
                    <span class="rk-muted" style="font-size:13px;">{{ count($selectedResponderIds) }} selected</span>
                </div>
            @endif
        </div>
    @endif

    <div id="rk-photo-lightbox" class="rk-lightbox" onclick="closeRkPhoto()" role="dialog" aria-modal="true" aria-label="Photo preview">
        <button type="button" class="rk-lightbox-close" aria-label="Close" onclick="closeRkPhoto()">&times;</button>
        <img id="rk-photo-lightbox-img" src="" alt="Incident photo">
    </div>
</div>

@push('scripts')
<script>
    window.openRkPhoto = function (src) {
        document.getElementById('rk-photo-lightbox-img').src = src;
        document.getElementById('rk-photo-lightbox').classList.add('rk-lightbox-open');
        document.body.style.overflow = 'hidden';
    };
    window.closeRkPhoto = function () {
        document.getElementById('rk-photo-lightbox').classList.remove('rk-lightbox-open');
        document.body.style.overflow = '';
    };
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeRkPhoto(); });
</script>
@endpush
