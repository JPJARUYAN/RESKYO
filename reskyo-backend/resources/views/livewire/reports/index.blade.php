<div>
    <div class="rk-page-head">
        <div>
            <h1 class="rk-page-title">Reports &amp; Analytics</h1>
            <p class="rk-page-sub">Incident statistics across a selected date range.</p>
        </div>
        <a class="rk-btn rk-btn-primary" target="_blank" href="{{ route('reports.pdf', ['from' => $dateFrom, 'to' => $dateTo, 'type' => $type]) }}">Download PDF report</a>
    </div>

    <div class="rk-toolbar">
        <div class="rk-field" style="margin:0;">
            <label for="r-from">From</label>
            <input id="r-from" type="date" class="rk-input" wire:model.live="dateFrom">
        </div>
        <div class="rk-field" style="margin:0;">
            <label for="r-to">To</label>
            <input id="r-to" type="date" class="rk-input" wire:model.live="dateTo">
        </div>
        <div class="rk-field" style="margin:0;">
            <label for="r-type">Incident type</label>
            <select id="r-type" class="rk-select" wire:model.live="type">
                <option value="">All types</option>
                @foreach ($types as $t)
                    <option value="{{ $t->id }}">{{ $t->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="rk-stat-grid rk-stat-grid-4">
        <div class="rk-stat-card">
            <div class="rk-stat-value">{{ $incidents->count() }}</div>
            <div class="rk-stat-label">Total incidents</div>
        </div>
        <div class="rk-stat-card">
            <div class="rk-stat-value">{{ $resolvedCount }}</div>
            <div class="rk-stat-label">Resolved</div>
        </div>
        <div class="rk-stat-card">
            <div class="rk-stat-value">{{ $avgResponseMinutes !== null ? $avgResponseMinutes.'m' : '—' }}</div>
            <div class="rk-stat-label">Avg verify time</div>
        </div>
        <div class="rk-stat-card">
            <div class="rk-stat-value">{{ $incidents->where('status', \App\Models\EmergencyIncident::STATUS_PENDING_VERIFICATION)->count() }}</div>
            <div class="rk-stat-label">Awaiting verification</div>
        </div>
    </div>

    <div class="rk-chart-grid">
        <div class="rk-card">
            <div class="rk-card-head"><h3>Incidents per day</h3></div>
            <div class="rk-chart-wrap"><canvas id="rkDailyChart"></canvas></div>
        </div>
        <div class="rk-card">
            <div class="rk-card-head"><h3>By status</h3></div>
            <div class="rk-chart-wrap"><canvas id="rkStatusChart"></canvas></div>
        </div>
    </div>

    <div class="rk-chart-grid">
        <div class="rk-card">
            <div class="rk-card-head"><h3>Top barangays</h3></div>
            <table class="rk-table">
                <tbody>
                    @forelse ($byBarangay as $barangay => $count)
                        <tr>
                            <td>{{ $barangay }}</td>
                            <td class="rk-th-actions">{{ $count }}</td>
                        </tr>
                    @empty
                        <tr><td class="rk-empty">No data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="rk-card">
            <div class="rk-card-head"><h3>Incidents in range</h3></div>
            <div class="rk-table-wrap">
                <table class="rk-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Type</th>
                            <th>Barangay</th>
                            <th>Status</th>
                            <th>Reported</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($incidents->sortByDesc('created_at')->take(15) as $incident)
                            <tr>
                                <td>{{ $incident->id }}</td>
                                <td>{{ $incident->incidentType?->name ?? '—' }}</td>
                                <td>{{ $incident->barangay?->name ?? '—' }}</td>
                                <td><x-status-badge :status="$incident->status" type="resident" /></td>
                                <td class="rk-cell-sub">{{ $incident->created_at->format('M j, Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="rk-empty">No incidents in range.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const statusColors = {
                pending_verification: '#F9A825',
                dispatched: '#1565C0',
                ongoing: '#00838F',
                resolved: '#2E7D32',
            };

            const dailyData = @json($perDay);
            const dailyCtx = document.getElementById('rkDailyChart');
            if (dailyCtx) {
                if (window.__rkDailyChart) window.__rkDailyChart.destroy();
                window.__rkDailyChart = new Chart(dailyCtx, {
                    type: 'bar',
                    data: {
                        labels: Object.keys(dailyData),
                        datasets: [{
                            label: 'Incidents',
                            data: Object.values(dailyData),
                            backgroundColor: '#E01D25',
                            borderRadius: 4,
                        }],
                    },
                    options: {
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
                    },
                });
            }

            const statusData = @json($byStatus);
            const statusCtx = document.getElementById('rkStatusChart');
            if (statusCtx) {
                if (window.__rkStatusChart) window.__rkStatusChart.destroy();
                window.__rkStatusChart = new Chart(statusCtx, {
                    type: 'doughnut',
                    data: {
                        labels: Object.keys(statusData).map((s) => s.replace(/_/g, ' ')),
                        datasets: [{
                            data: Object.values(statusData),
                            backgroundColor: Object.keys(statusData).map((s) => statusColors[s] || '#757575'),
                            borderWidth: 0,
                        }],
                    },
                    options: { maintainAspectRatio: false },
                });
            }
        })();
    </script>
</div>
