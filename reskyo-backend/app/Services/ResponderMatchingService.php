<?php

namespace App\Services;

use App\Models\Barangay;
use App\Models\Dispatch;
use App\Models\EmergencyIncident;
use App\Models\User;
use App\Models\VolunteerResponder;
use Illuminate\Database\Eloquent\Builder;

/**
 * Matches an emergency incident to nearby volunteer responders (Chapter II
 * 2.7.x dispatch workflow).
 *
 * Strategy (two-tier geofencing):
 *  1. Polygon geofencing — if the incident's barangay has a recorded boundary
 *     polygon, find available responders whose assigned barangay matches AND
 *     whose live GPS position falls inside the polygon (ray-casting test).
 *  2. Haversine radius — also find responders within a configurable radius
 *     (default 3 km) using bounding-box pre-filter + exact Haversine.
 *  3. Results are merged and deduplicated; same-barangay polygon matches are
 *     ranked first, then by Haversine distance.
 *  4. Only responders whose availability_status is "available" and who are
 *     approved + active are eligible.
 *
 * Dispatch rows are created here only when the CDRRMO operator explicitly
 * selects responders from the ranked list (Chapter II 2.5.1.8), or chooses
 * "Dispatch all nearby". Verification alone never notifies anybody.
 */
class ResponderMatchingService
{
    public const DEFAULT_RADIUS_KM = 3.0;

    /**
     * Find the ranked list of responders who could respond to this incident.
     *
     * @return Collection<int, VolunteerResponder> responders sorted nearest first
     */
    public function findCandidates(EmergencyIncident $incident, float $radiusKm = self::DEFAULT_RADIUS_KM): \Illuminate\Support\Collection
    {
        $polygonMatches = $this->polygonGeofenceQuery($incident)->get();
        $radiusMatches = $this->candidateQuery($incident, $radiusKm)->get();

        // Merge: polygon matches first (they're in the same barangay), then
        // distance-sorted radius matches, deduplicated by responder ID.
        $seen = collect();
        $merged = collect();

        foreach ($polygonMatches as $responder) {
            if (! $seen->has($responder->id)) {
                $seen->put($responder->id, true);
                $responder->distance_km = $responder->distance_km ?? 0;
                $merged->push($responder);
            }
        }

        foreach ($radiusMatches as $responder) {
            if (! $seen->has($responder->id)) {
                $seen->put($responder->id, true);
                $merged->push($responder);
            }
        }

        return $merged->sortBy('distance_km')->values();
    }

    /**
     * Create dispatches for an explicitly chosen subset of the ranked
     * candidates. IDs that are not currently nearby/available are ignored, as
     * are responders who are already active on the incident. This is the
     * human-in-the-loop path (Chapter II 2.5.1.8).
     *
     * @param  array<int, int|string>  $responderIds
     * @return Collection<int, Dispatch> the newly created dispatches
     */
    public function dispatchSelected(EmergencyIncident $incident, array $responderIds, float $radiusKm = self::DEFAULT_RADIUS_KM): \Illuminate\Support\Collection
    {
        $ids = collect($responderIds)
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique();

        if ($ids->isEmpty()) {
            return collect();
        }

        $alreadyAssigned = $this->alreadyAssignedIds($incident);

        $candidates = $this->findCandidates($incident, $radiusKm)
            ->reject(fn (VolunteerResponder $responder) => $alreadyAssigned->contains($responder->id))
            ->filter(fn (VolunteerResponder $responder) => $ids->contains($responder->id));

        return $candidates->map(fn (VolunteerResponder $responder): Dispatch => $this->assign($incident, $responder));
    }

    /**
     * Match responders and create a dispatch row per responder, recording the
     * assignment timestamp. Idempotent: responders already dispatched to this
     * incident are never re-dispatched.
     *
     * @return Collection<int, Dispatch> the newly created dispatches
     */
    public function dispatchNearest(EmergencyIncident $incident, float $radiusKm = self::DEFAULT_RADIUS_KM): \Illuminate\Support\Collection
    {
        $alreadyAssigned = $this->alreadyAssignedIds($incident);

        $candidates = $this->findCandidates($incident, $radiusKm)
            ->reject(fn (VolunteerResponder $responder) => $alreadyAssigned->contains($responder->id));

        return $candidates->map(fn (VolunteerResponder $responder): Dispatch => $this->assign($incident, $responder));
    }

    /**
     * IDs of responders with a live assignment on this incident.
     *
     * @return \Illuminate\Support\Collection<int, int>
     */
    public function alreadyAssignedIds(EmergencyIncident $incident): \Illuminate\Support\Collection
    {
        return Dispatch::where('incident_id', $incident->id)
            ->whereIn('status', $this->activeStatuses())
            ->pluck('volunteer_responder_id');
    }

    protected function assign(EmergencyIncident $incident, VolunteerResponder $responder): Dispatch
    {
        // Official CDRRMO responders are directed to respond; their assignment
        // is immediately acknowledged. Volunteers still accept/decline.
        $official = $responder->isOfficial();

        return Dispatch::create([
            'incident_id' => $incident->id,
            'volunteer_responder_id' => $responder->id,
            'status' => $official ? Dispatch::STATUS_ACCEPTED : Dispatch::STATUS_ASSIGNED,
            'assigned_at' => now(),
            'acknowledged_at' => $official ? now() : null,
        ]);
    }

    /**
     * Polygon-based geofencing: if the incident's barangay has a boundary
     * polygon, find responders assigned to that barangay whose live GPS
     * position falls inside the polygon. Also includes responders assigned to
     * the same barangay even without a polygon (barangay-proximity match).
     */
    protected function polygonGeofenceQuery(EmergencyIncident $incident): Builder
    {
        $baseQuery = VolunteerResponder::query()
            ->with('user')
            ->where('availability_status', VolunteerResponder::AVAILABILITY_AVAILABLE)
            ->where('is_approved', true)
            ->whereNotNull('current_latitude')
            ->whereNotNull('current_longitude')
            ->whereHas('user', fn ($q) => $q->where('is_active', true)
                ->whereIn('role', [User::ROLE_VOLUNTEER_RESPONDER, User::ROLE_CDRRMO_RESPONDER]));

        // If the incident has no barangay, fall back to Haversine only.
        if (! $incident->barangay_id) {
            return $baseQuery->whereRaw('1 = 0'); // return empty
        }

        $barangay = Barangay::find($incident->barangay_id);

        if (! $barangay) {
            return $baseQuery->whereRaw('1 = 0');
        }

        $distanceSql = DistanceCalculator::distanceExpression(
            'current_latitude',
            'current_longitude',
            (float) $incident->latitude,
            (float) $incident->longitude
        );

        // Responders assigned to the incident's barangay.
        $query = $baseQuery
            ->where('assigned_barangay_id', $incident->barangay_id)
            ->select('volunteer_responders.*')
            ->selectRaw($distanceSql.' AS distance_km');

        // If the barangay has a polygon boundary, also verify the responder's
        // live GPS position is inside the polygon (ray-casting).
        if (! empty($barangay->polygon) && count($barangay->polygon) >= 3) {
            // Build a MySQL POINT from each responder's coordinates and test
            // ST_Contains against the barangay's polygon geometry.
            $polygonWkt = $this->polygonToWkt($barangay->polygon);

            $query->whereRaw(sprintf(
                "ST_Contains(ST_GeomFromText('%s'), ST_GeomFromText(CONCAT('POINT(', current_longitude, ' ', current_latitude, ')')))",
                $polygonWkt
            ));
        }

        return $query->orderBy('distance_km');
    }

    /**
     * Haversine radius pre-filter: bounding-box + exact distance.
     * This is the fallback when no polygon data is available, and also catches
     * responders outside the barangay boundary but within the radius.
     */
    protected function candidateQuery(EmergencyIncident $incident, float $radiusKm): Builder
    {
        $latPad = $radiusKm / 111.32;
        $lngPad = $radiusKm / (111.32 * cos(deg2rad($incident->latitude)));

        $latMin = $incident->latitude - $latPad;
        $latMax = $incident->latitude + $latPad;
        $lngMin = $incident->longitude - $lngPad;
        $lngMax = $incident->longitude + $lngPad;

        $distanceSql = DistanceCalculator::distanceExpression(
            'current_latitude',
            'current_longitude',
            (float) $incident->latitude,
            (float) $incident->longitude
        );

        return VolunteerResponder::query()
            ->with('user')
            ->where('availability_status', VolunteerResponder::AVAILABILITY_AVAILABLE)
            ->where('is_approved', true)
            ->whereNotNull('current_latitude')
            ->whereNotNull('current_longitude')
            ->whereHas('user', fn ($q) => $q->where('is_active', true)
                ->whereIn('role', [User::ROLE_VOLUNTEER_RESPONDER, User::ROLE_CDRRMO_RESPONDER]))
            ->whereBetween('current_latitude', [$latMin, $latMax])
            ->whereBetween('current_longitude', [$lngMin, $lngMax])
            ->select('volunteer_responders.*')
            ->selectRaw($distanceSql.' AS distance_km')
            ->having('distance_km', '<=', $radiusKm)
            ->orderBy('distance_km')
            ->orderByDesc('updated_at');
    }

    /**
     * Convert a GeoJSON-style polygon (array of [lng, lat] pairs) to a WKT
     * POLYGON string for MySQL spatial functions.
     */
    protected function polygonToWkt(array $ring): string
    {
        $coords = array_map(fn (array $p) => sprintf('%s %s', $p[0], $p[1]), $ring);

        // Close the ring if not already closed.
        if ($coords[0] !== end($coords)) {
            $coords[] = $coords[0];
        }

        return 'POLYGON((' . implode(', ', $coords) . '))';
    }

    protected function activeStatuses(): array
    {
        return [
            Dispatch::STATUS_ASSIGNED,
            Dispatch::STATUS_ACCEPTED,
            Dispatch::STATUS_EN_ROUTE,
            Dispatch::STATUS_ARRIVED_ON_SCENE,
            Dispatch::STATUS_OPERATION_ONGOING,
        ];
    }
}
