<?php

namespace Database\Factories;

use App\Models\Barangay;
use App\Models\EmergencyIncident;
use App\Models\IncidentType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmergencyIncident>
 */
class EmergencyIncidentFactory extends Factory
{
    protected $model = EmergencyIncident::class;

    public function definition(): array
    {
        return [
            'client_reference' => fake()->uuid(),
            'reporter_id' => User::factory()->create(['role' => User::ROLE_RESIDENT])->id,
            'incident_type_id' => IncidentType::factory(),
            'barangay_id' => Barangay::factory(),
            'description' => fake()->sentence(),
            'latitude' => fake()->latitude(6.8, 7.1),
            'longitude' => fake()->longitude(125.2, 125.4),
            'status' => EmergencyIncident::STATUS_PENDING_VERIFICATION,
            'reported_at' => now(),
        ];
    }

    public function at(float $lat, float $lng): static
    {
        return $this->state(fn () => [
            'latitude' => $lat,
            'longitude' => $lng,
        ]);
    }
}
