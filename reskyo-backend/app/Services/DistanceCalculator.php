<?php

namespace App\Services;

/**
 * Haversine distance calculator (Chapter I 1.3.3 / 1.4.1).
 *
 * Implements the literal Haversine formula used throughout the system:
 *
 *     distance_km = 6371 * ACOS(
 *         COS(RADIANS(lat1)) * COS(RADIANS(lat2)) *
 *         COS(RADIANS(lng2) - RADIANS(lng1)) +
 *         SIN(RADIANS(lat1)) * SIN(RADIANS(lat2))
 *     )
 *
 * Both the SQL expression (for queries) and the pure-PHP method (for in-app
 * calculations) come from this single class so every "X km away" label and
 * responder-matching query uses the exact same formula.
 */
class DistanceCalculator
{
    public const EARTH_RADIUS_KM = 6371.0;

    /**
     * Haversine distance in kilometers between two lat/lng points.
     */
    public static function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $radLat1 = deg2rad($lat1);
        $radLng1 = deg2rad($lng1);
        $radLat2 = deg2rad($lat2);
        $radLng2 = deg2rad($lng2);

        $inner = cos($radLat1) * cos($radLat2) * cos($radLng2 - $radLng1)
            + sin($radLat1) * sin($radLat2);

        // Clamp to [-1, 1] to guard ACOS against floating-point domain errors
        $inner = max(-1.0, min(1.0, $inner));

        return self::EARTH_RADIUS_KM * acos($inner);
    }

    /**
     * Raw SQL expression computing Haversine distance (in km) from a lat/lng
     * column pair to a reference point. Mirrors the formula exactly so it can
     * be cited directly in the defense.
     *
     * @param  string  $latColumn  fully qualified or plain column name
     * @param  string  $lngColumn  fully qualified or plain column name
     */
    public static function distanceExpression(string $latColumn, string $lngColumn, float $lat, float $lng): string
    {
        $inner = 'COS(RADIANS('.(float) $lat.')) * COS(RADIANS('.$latColumn.')) * '
            .'COS(RADIANS('.$lngColumn.') - RADIANS('.(float) $lng.')) + '
            .'SIN(RADIANS('.(float) $lat.')) * SIN(RADIANS('.$latColumn.'))';

        // LEAST/GREATEST clamp the ACOS argument to [-1, 1]; MariaDB returns NULL
        // (not 0) for out-of-range arguments, which would silently drop exact matches.
        return '('.self::EARTH_RADIUS_KM.' * ACOS(LEAST(1, GREATEST(-1, '.$inner.'))))';
    }
}
