<?php

namespace App\Http\Controllers;

use App\Models\VolunteerResponder;
use App\Services\ResponderGroupingService;
use Illuminate\Http\JsonResponse;

class ResponderGeoJsonController extends Controller
{
    /**
     * Responders/vehicles with known GPS positions as GeoJSON for the Leaflet
     * map. Responders assigned to the same vehicle, or standing within 150 m of
     * each other, are collapsed into one marker (Chapter II 2.5.1.12).
     */
    public function __invoke(ResponderGroupingService $grouping): JsonResponse
    {
        $bounds = config('digos.bounds');

        $responders = VolunteerResponder::with('user', 'assignedBarangay', 'vehicle', 'locationPings')
            ->whereNotNull('current_latitude')
            ->whereNotNull('current_longitude')
            ->whereBetween('current_latitude', [$bounds['min_lat'], $bounds['max_lat']])
            ->whereBetween('current_longitude', [$bounds['min_lng'], $bounds['max_lng']])
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->get();

        return response()->json([
            'type' => 'FeatureCollection',
            'features' => $grouping->features($responders),
            'generated_at' => now()->toIso8601String(),
        ]);
    }
}
