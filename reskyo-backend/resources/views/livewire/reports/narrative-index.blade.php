<div>
    <div class="rk-page-head">
        <div>
            <h1 class="rk-page-title">Narrative Reports</h1>
            <p class="rk-page-sub">Download and manage narrative reports submitted by volunteer responders.</p>
        </div>
        <a href="{{ route('reports.index') }}" class="rk-btn rk-btn-ghost">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:16px;height:16px;"><path d="M19 12H5m0 0l7 7m-7-7l7-7"/></svg>
            Back to Reports
        </a>
    </div>

    <div class="rk-card" style="margin-bottom: 1.5rem;">
        <div class="rk-toolbar">
            <div class="rk-field" style="flex:1;max-width:280px;">
                <label class="rk-label">Search</label>
                <input type="text" class="rk-input" placeholder="Filename, responder, description…" wire:model.live.debounce.300ms="search">
            </div>
            <div class="rk-field">
                <label class="rk-label">From</label>
                <input type="date" class="rk-input" wire:model.live="dateFrom">
            </div>
            <div class="rk-field">
                <label class="rk-label">To</label>
                <input type="date" class="rk-input" wire:model.live="dateTo">
            </div>
            <button class="rk-btn rk-btn-ghost" wire:click="resetFilters">Reset</button>
        </div>
    </div>

    <div class="rk-stat-grid rk-stat-grid-2">
        <div class="rk-stat-card">
            <div class="rk-stat-value">{{ $totalCount }}</div>
            <div class="rk-stat-label">Total Reports</div>
        </div>
        <div class="rk-stat-card">
            <div class="rk-stat-value">{{ $reports->count() }}</div>
            <div class="rk-stat-label">On This Page</div>
        </div>
    </div>

    <div class="rk-card">
        <div class="rk-table-wrap">
            <table class="rk-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>File</th>
                        <th>Incident</th>
                        <th>Barangay</th>
                        <th>Uploaded By</th>
                        <th>Size</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reports as $report)
                        <tr>
                            <td>#{{ $report->id }}</td>
                            <td>
                                <div style="display:flex;align-items:center;gap:8px;">
                                    @if ($report->mime_type === 'application/pdf')
                                        <span class="rk-badge rk-badge-red" style="font-size:10px;">PDF</span>
                                    @else
                                        <span class="rk-badge rk-badge-blue" style="font-size:10px;">DOC</span>
                                    @endif
                                    <span>{{ $report->original_filename }}</span>
                                </div>
                            </td>
                            <td>
                                @if ($report->dispatch?->incident)
                                    #{{ $report->dispatch->incident->id }}
                                    <span class="rk-cell-sub">
                                        {{ $report->dispatch->incident->incidentType?->name ?? '—' }}
                                    </span>
                                @else
                                    <span class="rk-muted">—</span>
                                @endif
                            </td>
                            <td>{{ $report->dispatch?->incident?->barangay?->name ?? '—' }}</td>
                            <td>{{ $report->user?->name ?? '—' }}</td>
                            <td class="rk-cell-sub">{{ $report->file_size_label }}</td>
                            <td class="rk-cell-sub">{{ $report->created_at?->format('M d, Y H:i') ?? '—' }}</td>
                            <td>
                                <div class="rk-btn-row">
                                    <a href="{{ route('reports.narratives.download', $report->id) }}"
                                       class="rk-btn rk-btn-ghost" style="padding:4px 10px;font-size:12px;" target="_blank">
                                        Download
                                    </a>
                                    <button class="rk-btn rk-btn-ghost" style="padding:4px 10px;font-size:12px;color:var(--rk-red);"
                                            wire:click="delete({{ $report->id }})"
                                            wire:confirm="Delete this narrative report? This cannot be undone.">
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="rk-empty">No narrative reports found for the selected filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($reports->hasPages())
            <div class="rk-pagination">{{ $reports->links() }}</div>
        @endif
    </div>
</div>
