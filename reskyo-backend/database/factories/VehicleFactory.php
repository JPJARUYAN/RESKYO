<?php

namespace Database\Factories;

use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    protected $model = Vehicle::class;

    public function definition(): array
    {
        return [
            'name' => 'Rescue Vehicle '.fake()->numberBetween(1, 20),
            'plate_number' => strtoupper(fake()->bothify('??? ####')),
            'organization' => 'CDRRMO Digos',
            'capacity' => 4,
        ];
    }
}
