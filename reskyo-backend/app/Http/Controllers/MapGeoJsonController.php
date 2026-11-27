<?php

namespace App\Http\Controllers;

use App\Models\EmergencyIncident;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class MapGeoJsonController extends Controller
{
    /**
     * Active incidents as a GeoJSON FeatureCollection for the Leaflet map.
     */
    public function __invoke(): JsonResponse
    {
        $bounds = config('digos.bounds');

        $incidents = EmergencyIncident::with(['incidentType', 'barangay'])
            ->whereIn('status', [
                EmergencyIncident::STATUS_PENDING_VERIFICATION,
                EmergencyIncident::STATUS_VERIFIED,
                EmergencyIncident::STATUS_DISPATCHED,
                EmergencyIncident::STATUS_ONGOING,
                EmergencyIncident::STATUS_RESOLVED,
            ])
            ->whereBetween('latitude', [$bounds['min_lat'], $bounds['max_lat']])
            ->whereBetween('longitude', [$bounds['min_lng'], $bounds['max_lng']])
            ->get();

        $features = $incidents->map(fn (EmergencyIncident $incident) => [
            'type' => 'Feature',
            'geometry' => [
                'type' => 'Point',
                'coordinates' => [(float) $incident->longitude, (float) $incident->latitude],
            ],
            'properties' => [
                'id' => $incident->id,
                'title' => '#'.$incident->id.' — '.($incident->incidentType?->name ?? 'Incident'),
                'slug' => $incident->incidentType?->slug ?? 'other',
                'status' => $incident->status,
                'barangay' => $incident->barangay?->name,
                'description' => Str::limit($incident->description, 140),
                'url' => route('incidents.show', $incident->id),
            ],
        ])->values()->all();

        return response()->json([
            'type' => 'FeatureCollection',
            'features' => $features,
            'generated_at' => now()->toIso8601String(),
        ]);
    }
}
