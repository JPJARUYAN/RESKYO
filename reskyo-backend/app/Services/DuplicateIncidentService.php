<?php

namespace App\Services;

use App\Models\Dispatch;
use App\Models\EmergencyIncident;
use App\Models\IncidentDuplicateDismissal;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Chapter II 2.5.1.9: several residents/responders may report the same
 * emergency. This service surfaces reports that share the same incident type,
 * are close together (<500 m) and were filed close in time (<2 h) so the
 * CDRRMO can merge them into a single incident instead of dispatching twice.
 *
 * Nothing is merged automatically — the operator always confirms. A merged
 * report keeps its raw data and links to the master through duplicate_of_id.
 */
class DuplicateIncidentService
{
    public const DEFAULT_RADIUS_KM = 0.5;

    public const DEFAULT_WINDOW_HOURS = 2;

    /**
     * Reports that look like they describe the same emergency as $incident.
     *
     * @return Collection<int, EmergencyIncident> sorted nearest first
     */
    public function findPossibleDuplicates(
        EmergencyIncident $incident,
        float $radiusKm = self::DEFAULT_RADIUS_KM,
        int $windowHours = self::DEFAULT_WINDOW_HOURS,
    ): Collection {
        if (! $this->canHaveDuplicates($incident)) {
            return collect();
        }

        $dismissed = IncidentDuplicateDismissal::where('incident_id', $incident->id)
            ->pluck('duplicate_incident_id')
            ->all();

        $from = $incident->reported_at?->copy()->subHours($windowHours) ?? now()->subHours($windowHours);
        $to = $incident->reported_at?->copy()->addHours($windowHours) ?? now()->addHours($windowHours);

        // Cheap bounding-box pre-filter so we only Haversine a handful of rows.
        $latPad = $radiusKm / 111.32;
        $lngPad = $radiusKm / (111.32 * max(0.01, cos(deg2rad((float) $incident->latitude))));

        return EmergencyIncident::with(['incidentType', 'reporter', 'barangay'])
            ->where('id', '!=', $incident->id)
            ->where('incident_type_id', $incident->incident_type_id)
            ->whereNull('duplicate_of_id')
            ->whereIn('status', [
                EmergencyIncident::STATUS_PENDING_VERIFICATION,
                EmergencyIncident::STATUS_VERIFIED,
                EmergencyIncident::STATUS_DISPATCHED,
                EmergencyIncident::STATUS_ONGOING,
            ])
            ->whereNotIn('id', $dismissed)
            ->whereBetween('reported_at', [$from, $to])
            ->whereBetween('latitude', [$incident->latitude - $latPad, $incident->latitude + $latPad])
            ->whereBetween('longitude', [$incident->longitude - $lngPad, $incident->longitude + $lngPad])
            ->get()
            ->map(function (EmergencyIncident $candidate) use ($incident): EmergencyIncident {
                $candidate->distance_km = DistanceCalculator::haversineKm(
                    (float) $incident->latitude,
                    (float) $incident->longitude,
                    (float) $candidate->latitude,
                    (float) $candidate->longitude,
                );

                return $candidate;
            })
            ->filter(fn (EmergencyIncident $candidate): bool => $candidate->distance_km <= $radiusKm)
            ->sortBy('distance_km')
            ->values();
    }

    /**
     * Fold $duplicate into $master. The duplicate keeps its record but leaves
     * the active queue and points at the master.
     */
    public function merge(EmergencyIncident $duplicate, EmergencyIncident $master, ?User $actor = null): void
    {
        if ($duplicate->id === $master->id) {
            throw new \InvalidArgumentException('An incident cannot be a duplicate of itself.');
        }

        if (! $this->canHaveDuplicates($duplicate)) {
            throw new \RuntimeException('This report can no longer be merged.');
        }

        if ($master->duplicate_of_id !== null || $master->status === EmergencyIncident::STATUS_DUPLICATE) {
            throw new \RuntimeException('The target incident is itself a duplicate report.');
        }

        if ($this->activeDispatches($duplicate)->isNotEmpty()) {
            throw new \RuntimeException('Responders are already assigned to this report, so it cannot be merged.');
        }

        $duplicate->forceFill([
            'duplicate_of_id' => $master->id,
            'status' => EmergencyIncident::STATUS_DUPLICATE,
        ])->save();

        $duplicate->recordUpdate(
            'duplicate_merged',
            "Merged into incident #{$master->id} as a duplicate report.",
            $actor
        );

        $master->recordUpdate(
            'duplicate_linked',
            "Report #{$duplicate->id} was merged into this incident as a duplicate.",
            $actor
        );
    }

    /**
     * Remember that two reports are separate incidents so the suggestion stops
     * appearing in both directions.
     */
    public function dismiss(EmergencyIncident $incident, EmergencyIncident $other, ?User $actor = null): void
    {
        foreach ([[$incident, $other], [$other, $incident]] as [$a, $b]) {
            IncidentDuplicateDismissal::updateOrCreate(
                [
                    'incident_id' => $a->id,
                    'duplicate_incident_id' => $b->id,
                ],
                ['dismissed_by' => $actor?->id]
            );
        }
    }

    public function canHaveDuplicates(EmergencyIncident $incident): bool
    {
        return $incident->duplicate_of_id === null
            && ! in_array($incident->status, [
                EmergencyIncident::STATUS_DUPLICATE,
                EmergencyIncident::STATUS_RESOLVED,
            ], true);
    }

    /**
     * @return Collection<int, Dispatch>
     */
    protected function activeDispatches(EmergencyIncident $incident): Collection
    {
        return Dispatch::where('incident_id', $incident->id)
            ->whereIn('status', [
                Dispatch::STATUS_ASSIGNED,
                Dispatch::STATUS_ACCEPTED,
                Dispatch::STATUS_EN_ROUTE,
                Dispatch::STATUS_ARRIVED_ON_SCENE,
                Dispatch::STATUS_OPERATION_ONGOING,
            ])
            ->get();
    }
}
