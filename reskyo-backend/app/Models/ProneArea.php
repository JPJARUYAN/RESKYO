<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A geographic zone prone to a specific type of emergency, drawn on the admin
 * Live Map and used to auto-tag incoming incident reports.
 *
 * The `polygon` attribute holds a JSON array of [lng, lat] rings (GeoJSON
 * order) describing the zone boundary. `ProneArea::contains()` performs a
 * ray-casting point-in-polygon test so a reported lat/lng can be matched
 * against the recorded zones server-side.
 */
class ProneArea extends Model
{
    use HasFactory;

    /** Manually recorded hazard zone (CDRRMO/MGB geography). */
    public const SOURCE_HAZARD = 'hazard';

    /** Zone derived from actual incident reports (kept fresh by sync). */
    public const SOURCE_REPORTS = 'reports';

    protected $fillable = [
        'name',
        'barangay_id',
        'incident_type_id',
        'source',
        'description',
        'polygon',
    ];

    protected $casts = [
        'barangay_id' => 'integer',
        'incident_type_id' => 'integer',
        'source' => 'string',
        'polygon' => 'array',
    ];

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function incidentType(): BelongsTo
    {
        return $this->belongsTo(IncidentType::class);
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(EmergencyIncident::class, 'prone_area_id');
    }

    /**
     * Ray-casting point-in-polygon test against the recorded boundary.
     */
    public function contains(float $lat, float $lng): bool
    {
        $ring = $this->polygon ?? [];

        if (count($ring) < 3) {
            return false;
        }

        $inside = false;

        $j = count($ring) - 1;
        for ($i = 0; $i < count($ring); $i++) {
            [$lngI, $latI] = $ring[$i];
            [$lngJ, $latJ] = $ring[$j];

            if ((($latI > $lat) !== ($latJ > $lat))
                && ($lng < ($lngJ - $lngI) * ($lat - $latI) / ($latJ - $latI) + $lngI)) {
                $inside = ! $inside;
            }

            $j = $i;
        }

        return $inside;
    }
}
