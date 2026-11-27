<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Barangay extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'latitude',
        'longitude',
        'polygon',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'polygon' => 'array',
    ];

    public function residents(): HasMany
    {
        return $this->hasMany(Resident::class);
    }

    public function volunteerResponders(): HasMany
    {
        return $this->hasMany(VolunteerResponder::class, 'assigned_barangay_id');
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(EmergencyIncident::class);
    }

    /**
     * Ray-casting point-in-polygon test.
     * The polygon attribute holds a JSON array of [lng, lat] rings (GeoJSON order).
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
