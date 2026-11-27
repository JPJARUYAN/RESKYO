<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Incident #{{ $incident->id }} — RESKYO</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #1b1b1f; margin: 24px; }
        .rk-pdf-head { display: flex; justify-content: space-between; align-items: center; border-bottom: 3px solid #E01D25; padding-bottom: 10px; margin-bottom: 18px; }
        .rk-pdf-brand { font-size: 20px; font-weight: 800; letter-spacing: 1px; }
        .rk-pdf-brand span { color: #E01D25; }
        .rk-pdf-meta { font-size: 10px; color: #5b5b64; text-align: right; }
        .rk-pdf-section { margin-bottom: 18px; }
        .rk-pdf-section h3 { font-size: 13px; border-bottom: 1px solid #d5d5da; padding-bottom: 4px; margin: 0 0 8px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f3f3f5; text-align: left; padding: 5px 7px; font-size: 10px; text-transform: uppercase; }
        td { padding: 5px 7px; border-bottom: 1px solid #ececf0; vertical-align: top; }
        .rk-pdf-kv { width: auto; }
        .rk-pdf-kv td { border: none; padding: 3px 12px 3px 0; }
        .rk-pdf-kv td:first-child { font-weight: 600; width: 140px; color: #5b5b64; }
        .rk-pdf-badge { display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 10px; font-weight: 700; color: #fff; }
        .rk-pdf-badge-amber { background: #F5A623; }
        .rk-pdf-badge-blue { background: #2196F3; }
        .rk-pdf-badge-teal { background: #0B6B8A; }
        .rk-pdf-badge-green { background: #4CAF50; }
        .rk-pdf-badge-grey { background: #9E9E9E; }
        .rk-pdf-desc { background: #f7f7f9; padding: 10px; border-radius: 4px; line-height: 1.5; }
        .rk-pdf-footer { margin-top: 30px; border-top: 1px solid #d5d5da; padding-top: 8px; font-size: 9px; color: #999; text-align: center; }
    </style>
</head>
<body>
    <div class="rk-pdf-head">
        <div class="rk-pdf-brand">RESKYO <span>·</span> Incident Detail</div>
        <div class="rk-pdf-meta">
            Incident #{{ $incident->id }}<br>
            Generated {{ $generatedAt }} by {{ $generatedBy }}
        </div>
    </div>

    <div class="rk-pdf-section">
        <h3>Incident Information</h3>
        <table class="rk-pdf-kv">
            <tr><td>Incident ID</td><td>#{{ $incident->id }}</td></tr>
            <tr><td>Type</td><td>{{ $incident->incidentType?->name ?? '—' }}</td></tr>
            <tr><td>Status</td><td><span class="rk-pdf-badge rk-pdf-badge-{{ $statusColor }}">{{ $statusLabel }}</span></td></tr>
            <tr><td>Barangay</td><td>{{ $incident->barangay?->name ?? '—' }}</td></tr>
            <tr><td>Location (GPS)</td><td>{{ $incident->latitude }}, {{ $incident->longitude }}</td></tr>
            <tr><td>Reported At</td><td>{{ $incident->created_at->format('F j, Y \a\t h:i A') }}</td></tr>
            <tr><td>Reported By</td><td>{{ $incident->reporter?->name ?? '—' }}</td></tr>
        </table>
    </div>

    <div class="rk-pdf-section">
        <h3>Description</h3>
        <div class="rk-pdf-desc">{{ $incident->description ?: 'No description provided.' }}</div>
    </div>

    @if ($dispatch)
    <div class="rk-pdf-section">
        <h3>Dispatch Assignment</h3>
        <table class="rk-pdf-kv">
            <tr><td>Dispatch ID</td><td>#{{ $dispatch->id }}</td></tr>
            <tr><td>Status</td><td>{{ $dispatchStatusLabel }}</td></tr>
            <tr><td>Assigned At</td><td>{{ $dispatch->assigned_at?->format('F j, Y \a\t h:i A') ?? '—' }}</td></tr>
            @if ($dispatch->acknowledged_at)
                <tr><td>Acknowledged At</td><td>{{ $dispatch->acknowledged_at->format('F j, Y \a\t h:i A') }}</td></tr>
            @endif
            @if ($dispatch->completed_at)
                <tr><td>Completed At</td><td>{{ $dispatch->completed_at->format('F j, Y \a\t h:i A') }}</td></tr>
            @endif
        </table>
    </div>
    @endif

    @if ($incident->incidentUpdates->count())
    <div class="rk-pdf-section">
        <h3>Incident Timeline</h3>
        <table>
            <thead>
                <tr><th>Date / Time</th><th>Event</th><th>Details</th></tr>
            </thead>
            <tbody>
                @foreach ($incident->incidentUpdates->sortByDesc('created_at') as $update)
                    <tr>
                        <td>{{ $update->created_at->format('M j, Y H:i') }}</td>
                        <td>{{ ucfirst(str_replace('_', ' ', $update->event_type)) }}</td>
                        <td>{{ $update->message ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    <div class="rk-pdf-footer">
        RESKYO — GPS-Based Emergency Incident Reporting and Volunteer Responder Dispatch System · Digos City CDRRMO
    </div>
</body>
</html>
