<?php

namespace App\Services;

use App\Models\EmergencyIncident;
use App\Models\IncidentType;
use App\Models\ProneArea;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Report-driven prone-area zones.
 *
 * Zones can come from two sources:
 *  - `hazard`   : manually recorded geography (CDRRMO/MGB hazard maps).
 *  - `reports`  : clusters computed from the actual incident reports.
 *
 * The report source is kept accurate and real-time: `reportHotspots()` clusters
 * recent incidents (inside the Digos bounds) by emergency type and location,
 * so the map shows exactly where incidents have been happening within the
 * selected window. `syncFromReports()` folds those clusters back into the
 * recorded `prone_areas` table (source = reports) so incidents can be tagged
 * and the history stays queryable.
 */
class ProneAreaService
{
    /** Grid cell size (degrees lat) used for clustering, ~2.8 km. */
    public const REPORT_CELL_DEG = 0.025;

    /** Default recent-report window in days. */
    public const DEFAULT_WINDOW_DAYS = 14;

    /** Minimum reports for a cluster to be recorded as a prone zone. */
    public const MIN_REPORTS_TO_RECORD = 2;

    /** Reports within [ZONE_RADIUS_M] of the same type needed to draw a prone zone. */
    public const MIN_REPORTS_TO_ZONE = 5;

    /** Radius of a drawn prone-area zone (1 km). */
    public const ZONE_RADIUS_M = 1000;

    /** Per-type colors shared by the admin map and the mobile app. */
    public const TYPE_COLORS = [
        'fire' => '#E01D25',
        'rescue-operation' => '#0B6B8A',
        'vehicular-accident' => '#F5A623',
        'medical-emergency' => '#7B4FD6',
        'other' => '#7A8699',
    ];

    /**
     * Cluster recent incident reports by type + location grid cell.
     *
     * @return Collection<int, array{
     *     incident_type_id:int, type_name:string, type_slug:string,
     *     lat:float, lng:float, count:int, radius_deg:float, radius_m:float
     * }>
     */
    public static function reportHotspots(int $days = self::DEFAULT_WINDOW_DAYS): Collection
    {
        $bounds = config('digos.bounds');
        $cell = self::REPORT_CELL_DEG;

        $incidents = EmergencyIncident::query()
            ->with('incidentType')
            ->whereBetween('latitude', [$bounds['min_lat'], $bounds['max_lat']])
            ->whereBetween('longitude', [$bounds['min_lng'], $bounds['max_lng']])
            ->when($days > 0, fn ($q) => $q->where('created_at', '>=', now()->subDays($days)))
            ->get(['incident_type_id', 'latitude', 'longitude']);

        $clusters = collect();

        foreach ($incidents as $incident) {
            $cellLat = round($incident->latitude / $cell) * $cell;
            $cellLng = round($incident->longitude / ($cell * cos(deg2rad($incident->latitude)))) * $cell * cos(deg2rad($incident->latitude));

            $key = $incident->incident_type_id.'|'.$cellLat.'|'.round($cellLng, 4);

            $bucket = $clusters->get($key, ['lat_sum' => 0, 'lng_sum' => 0, 'count' => 0, 'type_id' => $incident->incident_type_id]);
            $bucket['lat_sum'] += $incident->latitude;
            $bucket['lng_sum'] += $incident->longitude;
            $bucket['count']++;
            $clusters->put($key, $bucket);
        }

        $types = IncidentType::get(['id', 'name', 'slug'])->keyBy('id');

        return $clusters->map(function (array $bucket) use ($types) {
            $count = $bucket['count'];
            $lat = $bucket['lat_sum'] / $count;
            $lng = $bucket['lng_sum'] / $count;

            // Radius grows with the number of reports so busier spots are bigger.
            $radiusDeg = min(0.08, 0.018 + $count * 0.004);
            $type = $types[$bucket['type_id']];

            return [
                'incident_type_id' => $bucket['type_id'],
                'type_name' => $type->name,
                'type_slug' => $type->slug,
                'lat' => $lat,
                'lng' => $lng,
                'count' => $count,
                'radius_deg' => $radiusDeg,
                'radius_m' => $radiusDeg * 111320,
            ];
        })->values();
    }

    /**
     * Resolve the single most relevant prone zone for a reported location.
     * Report-derived zones win over hazard zones, then type match, then the
     * most specific (smallest) polygon.
     */
    public static function resolveFor(float $lat, float $lng, int $incidentTypeId): ?ProneArea
    {
        $zones = ProneArea::with('incidentType')->get();

        $matches = $zones->filter(fn (ProneArea $zone) => $zone->contains($lat, $lng));

        if ($matches->isEmpty()) {
            return null;
        }

        return $matches->sortBy([
            fn (ProneArea $zone) => $zone->source === ProneArea::SOURCE_REPORTS ? 0 : 1,
            fn (ProneArea $zone) => $zone->incident_type_id === $incidentTypeId ? 0 : 1,
            fn (ProneArea $zone) => count($zone->polygon ?? []),
        ])->first();
    }

    /**
     * Regenerate the recorded report-derived zones from the current report
     * clusters, drop stale ones, and re-tag every incident. Keeps the DB
     * "records" accurate against the live reports.
     *
     * @return array{zones:int, tagged:int}
     */
    public static function syncFromReports(int $days = self::DEFAULT_WINDOW_DAYS): array
    {
        $hotspots = static::reportHotspots($days)
            ->filter(fn (array $h) => $h['count'] >= self::MIN_REPORTS_TO_RECORD);

        ProneArea::where('source', ProneArea::SOURCE_REPORTS)->delete();

        $zones = 0;

        foreach ($hotspots as $hotspot) {
            $r = $hotspot['radius_deg'];

            ProneArea::create([
                'name' => $hotspot['type_name'].' hotspot — recent reports ('.$hotspot['count'].')',
                'incident_type_id' => $hotspot['incident_type_id'],
                'source' => ProneArea::SOURCE_REPORTS,
                'description' => 'Auto-derived from '.$hotspot['count'].' recent report(s) within '.$days.' day(s).',
                'polygon' => [
                    [$hotspot['lng'] - $r, $hotspot['lat'] - $r],
                    [$hotspot['lng'] + $r, $hotspot['lat'] - $r],
                    [$hotspot['lng'] + $r, $hotspot['lat'] + $r],
                    [$hotspot['lng'] - $r, $hotspot['lat'] + $r],
                ],
            ]);

            $zones++;
        }

        $tagged = 0;

        EmergencyIncident::with('incidentType')
            ->get()
            ->each(function (EmergencyIncident $incident) use (&$tagged) {
                $zone = static::resolveFor(
                    (float) $incident->latitude,
                    (float) $incident->longitude,
                    (int) $incident->incident_type_id
                );

                if ($incident->prone_area_id !== $zone?->id) {
                    $incident->update(['prone_area_id' => $zone?->id]);
                    $tagged++;
                }
            });

        return ['zones' => $zones, 'tagged' => $tagged];
    }

    /**
     * Great-circle distance between two coordinates in meters.
     */
    public static function haversineMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earth = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $earth * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * Cluster incidents of the same type that lie within [self::ZONE_RADIUS_M]
     * of each other. Clusters of at least [self::MIN_REPORTS_TO_ZONE] become
     * prone-area zones (centroid + radius) labelled with the emergency type.
     *
     * @return list<array{type_slug:string, type_name:string, count:int, lat:float, lng:float, radius_m:int}>
     */
    public static function reportZones(Collection $incidents, int $radiusM = self::ZONE_RADIUS_M, int $minCount = self::MIN_REPORTS_TO_ZONE): array
    {
        $zones = [];

        $incidents->groupBy(fn (EmergencyIncident $i) => $i->incident_type_id ?? 0)->each(function (Collection $group) use ($radiusM, $minCount, &$zones): void {
            $remaining = $group->values();

            while ($remaining->isNotEmpty()) {
                $seed = $remaining->shift();
                $clusterIds = [$seed->id];
                $latSum = (float) $seed->latitude;
                $lngSum = (float) $seed->longitude;

                foreach ($remaining as $candidate) {
                    if (static::haversineMeters(
                        (float) $seed->latitude, (float) $seed->longitude,
                        (float) $candidate->latitude, (float) $candidate->longitude
                    ) <= $radiusM) {
                        $clusterIds[] = $candidate->id;
                        $latSum += (float) $candidate->latitude;
                        $lngSum += (float) $candidate->longitude;
                    }
                }

                $remaining = $remaining->reject(fn (EmergencyIncident $i) => in_array($i->id, $clusterIds, true));

                if (count($clusterIds) < $minCount) {
                    continue;
                }

                $type = $group->firstWhere('id', $clusterIds[0])?->incidentType;

                $zones[] = [
                    'type_slug' => $type?->slug ?? 'other',
                    'type_name' => $type?->name ?? 'Other',
                    'count' => count($clusterIds),
                    'lat' => $latSum / count($clusterIds),
                    'lng' => $lngSum / count($clusterIds),
                    'radius_m' => $radiusM,
                ];
            }
        });

        return $zones;
    }

    /**
     * Build the prone-areas GeoJSON FeatureCollection for the maps.
     *
     * Every past emergency report (inside the Digos bounds and the selected
     * window) is returned as a Point feature, newest first, plus a Polygon
     * zone for each cluster of 5+ reports of the same type within 1 km, so the
     * map shows both the individual reports and the areas prone to each
     * emergency type. Recorded hazard zones are appended as Polygon features.
     *
     * @return array{type:string, features:list<array<string, mixed>>, generated_at:string, window_days:int}
     */
    public static function geoJson(int $days = self::DEFAULT_WINDOW_DAYS, array $colors = self::TYPE_COLORS): array
    {
        $days = max(0, min(3650, $days));
        $bounds = config('digos.bounds');

        $incidents = EmergencyIncident::with(['incidentType', 'barangay'])
            ->whereBetween('latitude', [$bounds['min_lat'], $bounds['max_lat']])
            ->whereBetween('longitude', [$bounds['min_lng'], $bounds['max_lng']])
            ->when($days > 0, fn ($q) => $q->where('created_at', '>=', now()->subDays($days)))
            ->orderByDesc('created_at')
            ->get();

        $features = collect();

        // Individual past reports as Point feature markers, newest first.
        foreach ($incidents as $incident) {
            $typeSlug = $incident->incidentType?->slug ?? 'other';
            $typeName = $incident->incidentType?->name ?? 'Incident';

            $features->push([
                'type' => 'Feature',
                'geometry' => [
                    'type' => 'Point',
                    'coordinates' => [(float) $incident->longitude, (float) $incident->latitude],
                ],
                'properties' => [
                    'id' => $incident->id,
                    'name' => '#'.$incident->id.' — '.$typeName,
                    'barangay' => $incident->barangay?->name,
                    'type_slug' => $typeSlug,
                    'type_name' => $typeName,
                    'description' => Str::limit((string) $incident->description, 140),
                    'status' => $incident->status,
                    'source' => 'reports',
                    'report_source' => $incident->source,
                    'incident_count' => 1,
                    'report_window_days' => $days,
                    'created_at' => $incident->created_at?->toIso8601String(),
                    'radius_m' => null,
                    'color' => $colors[$typeSlug] ?? $colors['other'] ?? '#7A8699',
                ],
            ]);
        }

        // Zone polygons from clustered report data (5+ reports of same type within 1 km)
        foreach (static::reportZones($incidents) as $zone) {
            $typeSlug = $zone['type_slug'];
            $radiusM = $zone['radius_m'];
            $dLat = $radiusM / 111320;
            $dLng = $radiusM / (111320 * 0.9931);
            $ring = [];

            for ($i = 0; $i < 32; $i++) {
                $angle = 2 * M_PI * $i / 32;
                $ring[] = [$zone['lng'] + $dLng * cos($angle), $zone['lat'] + $dLat * sin($angle)];
            }

            $ring[] = $ring[0];

            $features->push([
                'type' => 'Feature',
                'geometry' => [
                    'type' => 'Polygon',
                    'coordinates' => [$ring],
                ],
                'properties' => [
                    'id' => null,
                    'name' => $zone['type_name'].' prone area',
                    'barangay' => null,
                    'type_slug' => $typeSlug,
                    'type_name' => $zone['type_name'],
                    'description' => $zone['count'].' recent '.$zone['type_name'].' reports within '.($radiusM / 1000).' km',
                    'status' => null,
                    'source' => ProneArea::SOURCE_REPORTS,
                    'incident_count' => $zone['count'],
                    'report_window_days' => $days,
                    'created_at' => null,
                    'radius_m' => $radiusM,
                    'color' => $colors[$typeSlug] ?? $colors['other'] ?? '#7A8699',
                ],
            ]);
        }

        // Hazard zones from the recorded prone_areas table (polygons only).
        $hazardZones = ProneArea::with('incidentType')
            ->where('source', ProneArea::SOURCE_HAZARD)
            ->whereNotNull('polygon')
            ->get();

        foreach ($hazardZones as $zone) {
            $polygon = $zone->polygon;
            if (empty($polygon) || count($polygon) < 3) continue;

            $typeSlug = $zone->incidentType?->slug ?? 'other';
            $color = $colors[$typeSlug] ?? $colors['other'] ?? '#7A8699';

            // Convert stored [lng, lat] pairs into Leaflet-ready ring.
            $ring = array_map(fn (array $pt) => [$pt[0], $pt[1]], $polygon);
            $ring[] = $ring[0];

            // Compute centroid for tooltip positioning.
            $latSum = array_sum(array_map(fn (array $pt) => $pt[1], $polygon)) / count($polygon);
            $lngSum = array_sum(array_map(fn (array $pt) => $pt[0], $polygon)) / count($polygon);

            $features->push([
                'type' => 'Feature',
                'geometry' => [
                    'type' => 'Polygon',
                    'coordinates' => [$ring],
                ],
                'properties' => [
                    'id' => $zone->id,
                    'name' => $zone->name,
                    'barangay' => null,
                    'type_slug' => $typeSlug,
                    'type_name' => $zone->incidentType?->name ?? 'Other',
                    'description' => $zone->description ?? 'Hazard zone',
                    'status' => null,
                    'source' => ProneArea::SOURCE_HAZARD,
                    'incident_count' => 0,
                    'report_window_days' => $days,
                    'created_at' => $zone->created_at?->toIso8601String(),
                    'radius_m' => 0,
                    'color' => $color,
                ],
            ]);
        }

        return [
            'type' => 'FeatureCollection',
            'features' => $features->all(),
            'generated_at' => now()->toIso8601String(),
            'window_days' => $days,
        ];
    }

    /**
     * Re-tag every incident against the recorded zones. Used after seeding the
     * prone areas so historical incidents inherit their zone tags.
     */
    public static function backfill(): int
    {
        $updated = 0;

        EmergencyIncident::with('incidentType')
            ->get()
            ->each(function (EmergencyIncident $incident) use (&$updated) {
                $zone = static::resolveFor(
                    (float) $incident->latitude,
                    (float) $incident->longitude,
                    (int) $incident->incident_type_id
                );

                if ($incident->prone_area_id !== $zone?->id) {
                    $incident->update(['prone_area_id' => $zone?->id]);
                    $updated++;
                }
            });

        return $updated;
    }
}
