<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ProneAreaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /api/prone-areas - recorded hazard zones + live report hotspots for the
 * mobile "prone areas" map. Same GeoJSON the admin Live Map uses, minus the
 * admin-only color table (the app maps type slugs to its own colors).
 */
class ProneAreaController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $days = (int) $request->integer('days', ProneAreaService::DEFAULT_WINDOW_DAYS);

        return response()->json(ProneAreaService::geoJson($days));
    }
}
