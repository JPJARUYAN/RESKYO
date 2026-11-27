<?php

namespace Tests\Unit;

use App\Services\DistanceCalculator;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the Haversine implementation used by responder matching and every
 * "X km away" label (Chapter I 1.3.3 / 1.4.1). Earth radius is 6371 km.
 */
class DistanceCalculatorTest extends TestCase
{
    public function test_same_point_is_zero(): void
    {
        $this->assertEqualsWithDelta(
            0.0,
            DistanceCalculator::haversineKm(6.822, 125.3245, 6.822, 125.3245),
            1e-6
        );
    }

    public function test_quarter_circumference_along_the_equator(): void
    {
        // 90 degrees of arc on a 6371 km sphere = 10007.5 km.
        $km = DistanceCalculator::haversineKm(0.0, 0.0, 0.0, 90.0);

        $this->assertEqualsWithDelta(10007.5, $km, 1.0);
    }

    public function test_antipodal_points_clamp_to_half_circumference(): void
    {
        // 180 degrees of arc = half the great-circle circumference = 20015 km.
        $km = DistanceCalculator::haversineKm(0.0, 0.0, 0.0, 180.0);

        $this->assertEqualsWithDelta(20015.09, $km, 1.0);
    }

    public function test_digos_city_to_davao_city_distance(): void
    {
        // Crow-flies distance between Digos (6.822, 125.3245) and Davao
        // City (7.0707, 125.6087) is roughly 42 km.
        $km = DistanceCalculator::haversineKm(6.822, 125.3245, 7.0707, 125.6087);

        $this->assertGreaterThan(35.0, $km);
        $this->assertLessThan(50.0, $km);
    }

    public function test_distance_is_symmetric(): void
    {
        $a = DistanceCalculator::haversineKm(6.822, 125.3245, 7.0707, 125.6087);
        $b = DistanceCalculator::haversineKm(7.0707, 125.6087, 6.822, 125.3245);

        $this->assertEqualsWithDelta($a, $b, 1e-6);
    }

    public function test_near_antipodal_points_never_yield_nan(): void
    {
        $km = DistanceCalculator::haversineKm(0.0, 0.0, 0.0, 179.9);

        $this->assertTrue(is_finite($km));
        $this->assertGreaterThan(20000.0, $km);
    }
}
