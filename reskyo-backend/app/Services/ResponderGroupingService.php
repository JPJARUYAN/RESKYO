<?php

namespace App\Services;

use App\Models\VolunteerResponder;
use Illuminate\Support\Collection;

/**
 * Chapter II 2.5.1.12: collapse responders into one marker per vehicle, and
 * cluster unassigned responders who are standing near each other. The map then
 * shows "Rescue Vehicle 1 (4)" instead of four overlapping pins.
 */
class ResponderGroupingService
{
    public const PROXIMITY_RADIUS_KM = 0.15;

    /**
     * @param  Collection<int, VolunteerResponder>  $responders
     * @return array<int, array<string, mixed>> GeoJSON features
     */
    public function features(Collection $responders): array
    {
        $located = $responders->filter(fn (VolunteerResponder $r) => $r->current_latitude !== null
            && $r->current_longitude !== null);

        $features = [];

        // Explicit vehicle assignments always render as one marker.
        $vehicles = $located->filter(fn (VolunteerResponder $r) => $r->vehicle_id !== null)
            ->groupBy('vehicle_id');

        foreach ($vehicles as $members) {
            $features[] = $this->vehicleFeature($members);
        }

        // Unassigned responders are greedily clustered by proximity.
        $loose = $located->filter(fn (VolunteerResponder $r) => $r->vehicle_id === null)->values();

        while ($loose->isNotEmpty()) {
            $seed = $loose->shift();
            $cluster = collect([$seed]);

            $loose = $loose->filter(function (VolunteerResponder $candidate) use ($seed, $cluster) {
                $nearSeed = DistanceCalculator::haversineKm(
                    (float) $seed->current_latitude,
                    (float) $seed->current_longitude,
                    (float) $candidate->current_latitude,
                    (float) $candidate->current_longitude,
                ) <= self::PROXIMITY_RADIUS_KM;

                if ($nearSeed) {
                    $cluster->push($candidate);

                    return false;
                }

                return true;
            })->values();

            $features[] = $cluster->count() > 1
                ? $this->proximityFeature($cluster)
                : $this->responderFeature($seed);
        }

        return $features;
    }

    /**
     * @param  Collection<int, VolunteerResponder>  $members
     */
    protected function vehicleFeature(Collection $members): array
    {
        $vehicle = $members->first()->vehicle;
        $availability = $this->dominantAvailability($members);

        return [
            'type' => 'Feature',
            'geometry' => [
                'type' => 'Point',
                'coordinates' => $this->centroid($members),
            ],
            'properties' => [
                'id' => 'vehicle-'.$members->first()->vehicle_id,
                'group_type' => 'vehicle',
                'vehicle_id' => $members->first()->vehicle_id,
                'name' => $vehicle?->displayName() ?? 'Response vehicle',
                'plate_number' => $vehicle?->plate_number,
                'organization' => $vehicle?->organization,
                'availability' => $availability,
                'barangay' => $this->barangayLabel($members),
                'skills' => $this->skills($members),
                'group_size' => $members->count(),
                'members' => $members->map(fn (VolunteerResponder $r) => $r->user?->name ?? 'Responder')->values()->all(),
                'trail' => $this->trail($members),
                'updated' => $this->updatedLabel($members),
            ],
        ];
    }

    /**
     * @param  Collection<int, VolunteerResponder>  $members
     */
    protected function proximityFeature(Collection $members): array
    {
        return [
            'type' => 'Feature',
            'geometry' => [
                'type' => 'Point',
                'coordinates' => $this->centroid($members),
            ],
            'properties' => [
                'id' => 'group-'.$members->min('id'),
                'group_type' => 'proximity',
                'vehicle_id' => null,
                'name' => 'Responder group',
                'plate_number' => null,
                'organization' => null,
                'availability' => $this->dominantAvailability($members),
                'barangay' => $this->barangayLabel($members),
                'skills' => $this->skills($members),
                'group_size' => $members->count(),
                'members' => $members->map(fn (VolunteerResponder $r) => $r->user?->name ?? 'Responder')->values()->all(),
                'trail' => $this->trail($members),
                'updated' => $this->updatedLabel($members),
            ],
        ];
    }

    protected function responderFeature(VolunteerResponder $responder): array
    {
        return [
            'type' => 'Feature',
            'geometry' => [
                'type' => 'Point',
                'coordinates' => [(float) $responder->current_longitude, (float) $responder->current_latitude],
            ],
            'properties' => [
                'id' => $responder->id,
                'group_type' => 'responder',
                'vehicle_id' => null,
                'name' => $responder->user?->name ?? 'Responder',
                'plate_number' => null,
                'organization' => $responder->organization,
                'availability' => $responder->availability_status,
                'barangay' => $responder->assignedBarangay?->name ?? 'Unassigned',
                'skills' => is_array($responder->skills) ? $responder->skills : [],
                'group_size' => 1,
                'members' => [$responder->user?->name ?? 'Responder'],
                'trail' => $this->trail(collect([$responder])),
                'updated' => $responder->updated_at?->diffForHumans() ?? '',
            ],
        ];
    }

    /**
     * @param  Collection<int, VolunteerResponder>  $members
     * @return array<int, array{0: float, 1: float}>
     */
    protected function trail(Collection $members): array
    {
        $points = collect();

        foreach ($members as $responder) {
            foreach ($responder->locationPings->take(30) as $ping) {
                $points->push([
                    'at' => $ping->captured_at?->getTimestamp() ?? 0,
                    'lng' => (float) $ping->longitude,
                    'lat' => (float) $ping->latitude,
                ]);
            }
        }

        return $points->sortBy('at')
            ->take(-60)
            ->map(fn (array $p) => [$p['lng'], $p['lat']])
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, VolunteerResponder>  $members
     * @return array{0: float, 1: float}
     */
    protected function centroid(Collection $members): array
    {
        return [
            round((float) $members->avg('current_longitude'), 8),
            round((float) $members->avg('current_latitude'), 8),
        ];
    }

    /**
     * @param  Collection<int, VolunteerResponder>  $members
     */
    protected function dominantAvailability(Collection $members): string
    {
        return $members->countBy('availability_status')->sortDesc()->keys()->first()
            ?? VolunteerResponder::AVAILABILITY_UNAVAILABLE;
    }

    /**
     * @param  Collection<int, VolunteerResponder>  $members
     */
    protected function barangayLabel(Collection $members): string
    {
        return $members->map(fn (VolunteerResponder $r) => $r->assignedBarangay?->name)
            ->filter()
            ->countBy()
            ->sortDesc()
            ->keys()
            ->first() ?? 'Unassigned';
    }

    /**
     * @param  Collection<int, VolunteerResponder>  $members
     * @return array<int, string>
     */
    protected function skills(Collection $members): array
    {
        return $members
            ->flatMap(fn (VolunteerResponder $r) => is_array($r->skills) ? $r->skills : [])
            ->unique()
            ->take(6)
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, VolunteerResponder>  $members
     */
    protected function updatedLabel(Collection $members): string
    {
        return $members->sortByDesc('updated_at')->first()?->updated_at?->diffForHumans() ?? '';
    }
}
