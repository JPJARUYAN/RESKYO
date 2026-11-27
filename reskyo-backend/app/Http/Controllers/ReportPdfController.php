<?php

namespace App\Http\Controllers;

use App\Models\EmergencyIncident;
use App\Models\IncidentType;
use App\Models\Report;
use App\Support\StatusCatalog;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Http\Request;

class ReportPdfController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'type' => ['nullable', 'integer', 'exists:incident_types,id'],
        ]);

        $dateFrom = $data['from'] ?? now()->startOfMonth()->format('Y-m-d');
        $dateTo = $data['to'] ?? now()->format('Y-m-d');

        $incidents = EmergencyIncident::with(['incidentType', 'barangay'])
            ->when(isset($data['type']) && $data['type'], fn ($q) => $q->where('incident_type_id', $data['type']))
            ->whereDate('created_at', '>=', $dateFrom)
            ->whereDate('created_at', '<=', $dateTo)
            ->orderByDesc('created_at')
            ->get();

        $filename = 'incident-report-'.$dateFrom.'-to-'.$dateTo.'.pdf';

        $report = Report::create([
            'title' => 'Incident Summary '.$dateFrom.' to '.$dateTo,
            'type' => 'incident_summary',
            'generated_by' => auth()->id(),
            'filters' => $data,
            'generated_at' => now(),
        ]);

        $report->update(['file_path' => 'reports/'.$filename]);

        $pdf = Pdf::loadView('reports.pdf', [
            'report' => $report,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'generatedBy' => auth()->user()->name,
            'generatedAt' => now()->format('F j, Y H:i'),
            'incidents' => $incidents,
            'resolvedCount' => $incidents->where('status', EmergencyIncident::STATUS_RESOLVED)->count(),
            'byStatus' => $incidents->groupBy('status')->map->count(),
            'statuses' => StatusCatalog::RESIDENT_STATUSES,
            'typeName' => isset($data['type']) && $data['type'] ? IncidentType::find($data['type'])?->name : 'All types',
        ])->setPaper('a4', 'portrait');

        return $pdf->download($filename);
    }
}
