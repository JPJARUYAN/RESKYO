<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barangay;
use App\Models\IncidentType;
use Illuminate\Http\JsonResponse;

class LookupController extends Controller
{
    /**
     * GET /api/incident-types - list for the resident report picker.
     */
    public function incidentTypes(): JsonResponse
    {
        return response()->json([
            'incident_types' => IncidentType::orderBy('name')->get(['id', 'name', 'slug', 'description']),
        ]);
    }

    /**
     * GET /api/barangays - list for resident profile / report context.
     * Includes center coordinates + boundary polygon so the app can reverse-
     * geocode the current GPS position to the containing barangay.
     */
    public function barangays(): JsonResponse
    {
        return response()->json([
            'barangays' => Barangay::orderBy('name')->get(['id', 'name', 'latitude', 'longitude', 'polygon']),
        ]);
    }
}
