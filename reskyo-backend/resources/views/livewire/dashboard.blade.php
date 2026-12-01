<div wire:poll.10s>
    <div class="rk-page-head">
        <div>
            <h1 class="rk-page-title">Dashboard</h1>
            <p class="rk-page-sub">Overview of active operations, responders and incidents as of {{ now()->format('M j, Y H:i') }}.</p>
        </div>
    </div>

    <div id="rk-pending-alerts"
         data-pending-count="{{ $pendingAlertCount }}"
         data-latest-id="{{ $latestAlertId }}"
         class="rk-alert-stack">
        @if ($pendingAlertCount > 0)
            <div class="rk-alert-banner" role="alert" aria-live="assertive">
                <div class="rk-alert-banner-head">
                    <span class="rk-alert-pulse" aria-hidden="true"></span>
                    <div>
                        <div class="rk-alert-banner-title">
                            {{ $pendingAlertCount }} new report{{ $pendingAlertCount === 1 ? '' : 's' }} awaiting review
                        </div>
                        <div class="rk-alert-banner-sub">
                            Acknowledge each report once the CDRRMO has reviewed it. This alert stays active until all are acknowledged.
                        </div>
                    </div>
                    <div class="rk-alert-banner-actions">
                        <button type="button" id="rk-enable-sound" class="rk-btn rk-btn-secondary">Enable alert sound</button>
                        <button type="button" class="rk-btn rk-btn-primary" wire:click="acknowledgeAll" wire:confirm="Acknowledge all pending reports?">
                            Acknowledge all
                        </button>
                    </div>
                </div>

                <div class="rk-alert-list">
                    @foreach ($pendingAlerts as $alert)
                        <div class="rk-alert-item">
                            <div class="rk-alert-item-main">
                                <div class="rk-alert-item-title">
                                    #{{ $alert->id }} &middot; {{ $alert->incidentType?->name ?? 'Incident' }}
                                    @if ($alert->barangay)
                                        <span class="rk-alert-item-place">{{ $alert->barangay->name }}</span>
                                    @endif
                                </div>
                                <div class="rk-alert-item-desc">{{ \Illuminate\Support\Str::limit($alert->description, 120) }}</div>
                            </div>
                            <div class="rk-alert-item-side">
                                <span class="rk-muted">{{ $alert->created_at->diffForHumans() }}</span>
                                <a href="{{ route('incidents.show', $alert) }}" class="rk-btn-text">Review</a>
                                <button type="button" class="rk-btn rk-btn-secondary" wire:click="acknowledge({{ $alert->id }})">
                                    Acknowledge
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <div class="rk-toolbar">
        <div class="rk-field">
            <label>From</label>
            <input type="date" class="rk-input" wire:model.live="dateFrom">
        </div>
        <div class="rk-field">
            <label>To</label>
            <input type="date" class="rk-input" wire:model.live="dateTo">
        </div>
        @if ($rangeActive)
            <div class="rk-field" style="justify-content:center;">
                <span class="rk-muted" style="font-size:13px;">Filtering {{ $rangeLabel }}
                    <button type="button" class="rk-btn-text" wire:click="resetFilters" style="margin-left:4px;">Clear</button>
                </span>
            </div>
        @else
            <div class="rk-field" style="justify-content:center;">
                <span class="rk-muted" style="font-size:13px;">Showing last 14 days</span>
            </div>
        @endif
    </div>

    <div class="rk-stats">
        <div class="rk-stat-card">
            <div class="rk-stat-icon" style="background:rgba(224,29,37,0.1);color:var(--rk-red);">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0-18 0"/><path d="M12 10a2 2 0 1 0 0 4a2 2 0 1 0 0-4m-4 8l1.5-3M15.5 15l1.5 3"/></svg>
            </div>
            <div>
                <div class="rk-stat-value">{{ $activeIncidents }}</div>
                <div class="rk-stat-label">Active Incidents</div>
            </div>
        </div>

        <div class="rk-stat-card">
            <div class="rk-stat-icon" style="background:rgba(46,125,50,0.12);color:var(--rk-green);">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 20h5v-2a4 4 0 0 0-3-3.87M9 20H4v-2a4 4 0 0 1 3-3.87M16 3.13a4 4 0 0 1 0 7.75M12 10a4 4 0 1 1-8 0 4 4 0 0 1 8 0z"/></svg>
            </div>
            <div>
                <div class="rk-stat-value">{{ $availableResponders }}</div>
                <div class="rk-stat-label">Available Responders</div>
            </div>
        </div>

        <div class="rk-stat-card">
            <div class="rk-stat-icon" style="background:rgba(0,131,143,0.12);color:var(--rk-teal);">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 20l-5.447-2.724A1 1 0 0 1 3 16.382V5.618a1 1 0 0 1 1.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0 0 21 18.382V7.618a1 1 0 0 0-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
            </div>
            <div>
                <div class="rk-stat-value">{{ $ongoingOperations }}</div>
                <div class="rk-stat-label">Ongoing Operations</div>
            </div>
        </div>

        <div class="rk-stat-card">
            <div class="rk-stat-icon" style="background:rgba(21,101,192,0.1);color:var(--rk-blue);">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12l2 2 4-4M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/></svg>
            </div>
            <div>
                <div class="rk-stat-value">{{ $resolved }}</div>
                <div class="rk-stat-label">Resolved {{ $rangeActive ? '' : 'Today' }}</div>
            </div>
        </div>
    </div>

    <div class="rk-grid-2">
        <div class="rk-card">
            <div class="rk-card-head">
                <h3>Incident trends {{ $rangeActive ? '— '.$rangeLabel : '— last 14 days' }}</h3>
            </div>
            <div class="rk-chart-wrap">
                <canvas id="rkTrendChart"></canvas>
            </div>
        </div>

        <div class="rk-card">
            <div class="rk-card-head">
                <h3>Recent incidents</h3>
                <a href="{{ route('incidents.index') }}" class="rk-btn-text">View all</a>
            </div>
            <div class="rk-table-wrap">
                <table class="rk-table">
                    <thead>
                        <tr>
                            <th>Incident</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>When</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentIncidents as $incident)
                            <tr>
                                <td>
                                    <a href="{{ route('incidents.show', $incident) }}" class="rk-cell-title">#{{ $incident->id }}</a>
                                    <div class="rk-cell-sub">{{ $incident->barangay?->name ?? 'No barangay' }} &middot; {{ $incident->sourceLabel() }}</div>
                                </td>
                                <td>{{ $incident->incidentType?->name ?? '—' }}</td>
                                <td><x-status-badge :status="$incident->status" type="resident" /></td>
                                <td><span class="rk-muted">{{ $incident->created_at->diffForHumans() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="rk-empty">No incidents reported yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        // The dashboard polls every 10s to refresh the acknowledgement banner,
        // so the chart must be (re)built whenever Livewire replaces the canvas.
        (function () {
            const labels = @json($chartLabels);
            const values = @json($chartData);

            function renderTrend() {
                if (typeof Chart === 'undefined') { return; }
                const el = document.getElementById('rkTrendChart');
                if (!el || el.dataset.rkChartReady === '1') { return; }

                new Chart(el, {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Incidents reported',
                            data: values,
                            backgroundColor: 'rgba(224, 29, 37, 0.65)',
                            hoverBackgroundColor: '#E01D25',
                            borderRadius: 6,
                            barPercentage: 0.65,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            y: { beginAtZero: true, ticks: { precision: 0 } },
                        },
                    },
                });

                el.dataset.rkChartReady = '1';
            }

            document.addEventListener('DOMContentLoaded', renderTrend);
            document.addEventListener('livewire:navigated', renderTrend);
            document.addEventListener('livewire:init', function () {
                Livewire.hook('morph.updated', function () { renderTrend(); });
            });

            if (document.readyState !== 'loading') { renderTrend(); }
        })();
    </script>
</div>

@push('scripts')
<script>
(function () {
    const SOUND_KEY = 'reskyo.dashboard.alertSound';
    const LAST_KEY = 'reskyo.dashboard.lastAlertId';
    let audioContext = null;
    let lastBeepAt = 0;

    function enableAudio() {
        if (audioContext) {
            audioContext.resume().catch(function () {});
            return;
        }
        const Ctx = window.AudioContext || window.webkitAudioContext;
        if (!Ctx) return;
        audioContext = new Ctx();
        audioContext.resume().catch(function () {});
    }

    function beep() {
        if (!audioContext) return;
        const now = audioContext.currentTime;
        [0, 0.22].forEach(function (offset, index) {
            const osc = audioContext.createOscillator();
            const gain = audioContext.createGain();
            osc.type = 'sine';
            osc.frequency.value = index === 0 ? 880 : 660;
            gain.gain.setValueAtTime(0.0001, now + offset);
            gain.gain.exponentialRampToValueAtTime(0.35, now + offset + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.0001, now + offset + 0.18);
            osc.connect(gain).connect(audioContext.destination);
            osc.start(now + offset);
            osc.stop(now + offset + 0.2);
        });
    }

    function updateSoundButton() {
        const button = document.getElementById('rk-enable-sound');
        if (!button) return;
        const enabled = localStorage.getItem(SOUND_KEY) === '1';
        const label = enabled ? 'Alert sound on' : 'Enable alert sound';
        // Only touch the DOM when something actually changes: the banner is
        // watched by a MutationObserver, so unconditional writes would retrigger
        // checkAlerts() forever and lock up the page.
        if (button.textContent !== label) {
            button.textContent = label;
        }
        if (button.classList.contains('rk-btn-primary') !== enabled) {
            button.classList.toggle('rk-btn-primary', enabled);
            button.classList.toggle('rk-btn-secondary', !enabled);
        }
    }

    function checkAlerts(repeat) {
        const box = document.getElementById('rk-pending-alerts');
        if (!box) return;

        const count = parseInt(box.dataset.pendingCount || '0', 10);
        const latest = parseInt(box.dataset.latestId || '0', 10);
        const lastSeen = parseInt(localStorage.getItem(LAST_KEY) || '0', 10);
        const isNew = latest > lastSeen;

        if (isNew) localStorage.setItem(LAST_KEY, String(latest));

        if (count > 0 && localStorage.getItem(SOUND_KEY) === '1') {
            const now = Date.now();
            // Beep for new reports immediately, then keep a reminder every
            // 15 seconds until every pending report is acknowledged.
            if ((isNew || repeat) && now - lastBeepAt > 2500) {
                enableAudio();
                beep();
                lastBeepAt = now;
            }
        }

        updateSoundButton();
    }

    function boot() {
        updateSoundButton();

        const box = document.getElementById('rk-pending-alerts');
        if (box) {
            new MutationObserver(function () { checkAlerts(false); })
                .observe(box, { childList: true, subtree: true, attributes: true });
        }

        checkAlerts(false);
        window.setInterval(function () { checkAlerts(true); }, 15000);
    }

    // Delegated listener survives Livewire re-renders of the banner.
    document.addEventListener('click', function (event) {
        const button = event.target.closest('#rk-enable-sound');
        if (!button) return;

        localStorage.setItem(SOUND_KEY, '1');
        enableAudio();
        beep();
        updateSoundButton();
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }

    document.addEventListener('livewire:navigated', boot);
})();
</script>
@endpush
