<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $report->title }}</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #1b1b1f; }
        .rk-pdf-head { display: flex; justify-content: space-between; align-items: center; border-bottom: 3px solid #E01D25; padding-bottom: 10px; margin-bottom: 18px; }
        .rk-pdf-brand { font-size: 20px; font-weight: 800; letter-spacing: 1px; }
        .rk-pdf-brand span { color: #E01D25; }
        .rk-pdf-meta { font-size: 10px; color: #5b5b64; text-align: right; }
        .rk-pdf-section { margin-bottom: 18px; }
        .rk-pdf-section h3 { font-size: 13px; border-bottom: 1px solid #d5d5da; padding-bottom: 4px; margin: 0 0 8px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f3f3f5; text-align: left; padding: 5px 7px; font-size: 10px; text-transform: uppercase; }
        td { padding: 5px 7px; border-bottom: 1px solid #ececf0; }
        .rk-pdf-kv td { border: none; padding: 2px 7px; }
        .rk-pdf-stat { display: inline-block; margin-right: 14px; padding: 8px 12px; background: #f7f7f9; border-radius: 6px; }
        .rk-pdf-stat b { display: block; font-size: 18px; color: #E01D25; }
    </style>
</head>
<body>
    <div class="rk-pdf-head">
        <div class="rk-pdf-brand">RESKYO <span>·</span> CDRRMO Report</div>
        <div class="rk-pdf-meta">
            Generated {{ $generatedAt }} by {{ $generatedBy }}<br>
            Period: {{ $dateFrom }} → {{ $dateTo }} · {{ $typeName }}
        </div>
    </div>

    <div class="rk-pdf-section">
        <div class="rk-pdf-stat"><b>{{ $incidents->count() }}</b>Total incidents</div>
        <div class="rk-pdf-stat"><b>{{ $resolvedCount }}</b>Resolved</div>
    </div>

    <div class="rk-pdf-section">
        <h3>Incidents by status</h3>
        <table class="rk-pdf-kv">
            @foreach ($statuses as $key => $meta)
                <tr><td>{{ $meta['label'] }}</td><td style="text-align:right;">{{ $byStatus[$key] ?? 0 }}</td></tr>
            @endforeach
        </table>
    </div>

    <div class="rk-pdf-section">
        <h3>Incident list</h3>
        <table>
            <thead>
                <tr><th>#</th><th>Type</th><th>Barangay</th><th>Status</th><th>Reported</th><th>Description</th></tr>
            </thead>
            <tbody>
                @forelse ($incidents as $incident)
                    <tr>
                        <td>{{ $incident->id }}</td>
                        <td>{{ $incident->incidentType?->name ?? '—' }}</td>
                        <td>{{ $incident->barangay?->name ?? '—' }}</td>
                        <td>{{ $statuses[$incident->status]['label'] ?? $incident->status }}</td>
                        <td>{{ $incident->created_at->format('M j, Y H:i') }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($incident->description, 60) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">No incidents in the selected range.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
