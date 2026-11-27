<?php

namespace App\Http\Controllers;

use App\Services\ProneAreaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Recorded prone-area zones + live report hotspots as a GeoJSON
 * FeatureCollection for the admin Live Map.
 *
 * Two feature kinds are returned:
 *  - `source: hazard`  — recorded hazard zones (polygons, kept on disk).
 *  - `source: reports` — hotspots computed in real time from the recent
 *    incident reports inside the `?days=` window, so the overlay is accurate
 *    against what residents are actually reporting right now.
 */
class ProneGeoJsonController extends Controller
{
    /** @var array<string, string> Kept for the admin map blade. */
    public const TYPE_COLORS = ProneAreaService::TYPE_COLORS;

    public function __invoke(Request $request): JsonResponse
    {
        $days = (int) $request->integer('days', ProneAreaService::DEFAULT_WINDOW_DAYS);

        return response()->json(ProneAreaService::geoJson($days));
    }
}
