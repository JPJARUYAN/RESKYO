<?php

namespace App\Models\Concerns;

use App\Services\DistanceCalculator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Adds reusable Haversine distance scopes to any model that has
 * latitude/longitude columns (default: `latitude` / `longitude`).
 */
trait HasCoordinates
{
    /**
     * Name of the latitude column (override per model when needed).
     */
    public function getLatitudeColumn(): string
    {
        return 'latitude';
    }

    /**
     * Name of the longitude column (override per model when needed).
     */
    public function getLongitudeColumn(): string
    {
        return 'longitude';
    }

    /**
     * Add a `distance_km` column to the select computing distance to a point.
     */
    public function scopeWithDistanceTo(Builder $query, float $latitude, float $longitude, string $as = 'distance_km'): Builder
    {
        $model = $query->getModel();

        return $query->selectRaw(
            DistanceCalculator::distanceExpression($model->getLatitudeColumn(), $model->getLongitudeColumn(), $latitude, $longitude)
                .' AS '.$as
        );
    }

    /**
     * Filter rows to those within the given radius (km) of a point.
     */
    public function scopeWithinRadius(Builder $query, float $latitude, float $longitude, float $radiusKm): Builder
    {
        $model = $query->getModel();

        $expression = DistanceCalculator::distanceExpression(
            $model->getLatitudeColumn(),
            $model->getLongitudeColumn(),
            $latitude,
            $longitude
        );

        return $query->whereRaw($expression.' <= ?', [$radiusKm]);
    }
}
