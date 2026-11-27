<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Dispatch;
use App\Support\StatusCatalog;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class IncidentDetailPdfController extends Controller
{
    /**
     * GET /api/dispatches/{dispatch}/incident-pdf
     *
     * Generates a PDF of the incident details assigned to the responder.
     * Used for preparing narrative reports after the response operation.
     */
    public function __invoke(Request $request, Dispatch $dispatch): Response
    {
        $responder = $request->user()->volunteerResponder;

        if (! $responder || $dispatch->volunteer_responder_id !== $responder->id) {
            abort(403, 'You are not assigned to this dispatch.');
        }

        $incident = $dispatch->incident()
            ->with(['incidentType', 'barangay', 'reporter', 'incidentUpdates', 'dispatches'])
            ->firstOrFail();

        $statusMeta = StatusCatalog::resident($incident->status);
        $dispatchStatusMeta = StatusCatalog::dispatch($dispatch->status);

        $filename = 'incident-'.$incident->id.'-dispatch-'.$dispatch->id.'.pdf';

        $pdf = Pdf::loadView('reports.incident-detail', [
            'incident' => $incident,
            'dispatch' => $dispatch,
            'generatedAt' => now()->format('F j, Y H:i'),
            'generatedBy' => $request->user()->name,
            'statusLabel' => $statusMeta['label'],
            'statusColor' => $statusMeta['color'],
            'dispatchStatusLabel' => $dispatchStatusMeta['label'],
        ])->setPaper('a4', 'portrait');

        return $pdf->download($filename);
    }
}
