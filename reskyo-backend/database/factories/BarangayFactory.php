<?php

namespace Database\Factories;

use App\Models\Barangay;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Barangay>
 */
class BarangayFactory extends Factory
{
    protected $model = Barangay::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->city(),
            'latitude' => fake()->latitude(6.0, 7.2),
            'longitude' => fake()->longitude(125.0, 125.7),
        ];
    }
}
