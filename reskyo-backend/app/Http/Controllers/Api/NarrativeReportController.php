<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Dispatch;
use App\Models\NarrativeReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NarrativeReportController extends Controller
{
    public function store(Request $request, int $dispatchId): JsonResponse
    {
        $dispatch = Dispatch::with('volunteerResponder')->findOrFail($dispatchId);

        $user = $request->user();
        if ($dispatch->volunteerResponder->user_id !== $user->id && !$user->isCdrrmoPersonnel()) {
            abort(403);
        }

        $validated = $request->validate([
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,doc,docx'],
        ]);

        $file = $request->file('file');
        $path = $file->store('narrative-reports', 'private');

        $report = NarrativeReport::create([
            'dispatch_id' => $dispatch->id,
            'user_id' => Auth::id(),
            'file_path' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
        ]);

        return response()->json(['report' => $report], 201);
    }

    public function index(int $dispatchId): JsonResponse
    {
        $dispatch = Dispatch::findOrFail($dispatchId);

        $reports = $dispatch->narrativeReports()
            ->with('user:id,name')
            ->latest()
            ->get();

        return response()->json(['reports' => $reports]);
    }

    public function download(Request $request, int $dispatchId, int $reportId): StreamedResponse|JsonResponse
    {
        $dispatch = Dispatch::findOrFail($dispatchId);
        $report = $dispatch->narrativeReports()->findOrFail($reportId);

        $disk = Storage::disk('private');
        if (! $disk->exists($report->file_path)) {
            return response()->json(['message' => 'File not found'], 404);
        }

        return $disk->download($report->file_path, $report->original_filename);
    }

    public function destroy(Request $request, int $dispatchId, int $reportId): JsonResponse
    {
        $dispatch = Dispatch::with('volunteerResponder')->findOrFail($dispatchId);
        $report = $dispatch->narrativeReports()->findOrFail($reportId);

        $user = $request->user();
        if ($dispatch->volunteerResponder->user_id !== $user->id && !$user->isCdrrmoPersonnel()) {
            abort(403);
        }

        Storage::disk('private')->delete($report->file_path);
        $report->delete();

        return response()->json(['message' => 'Report deleted']);
    }
}
