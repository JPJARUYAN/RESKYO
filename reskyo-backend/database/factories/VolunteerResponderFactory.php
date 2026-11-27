<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\VolunteerResponder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VolunteerResponder>
 */
class VolunteerResponderFactory extends Factory
{
    protected $model = VolunteerResponder::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->create(['role' => User::ROLE_VOLUNTEER_RESPONDER])->id,
            'phone' => fake()->numerify('09##########'),
            'skills' => ['first aid'],
            'availability_status' => VolunteerResponder::AVAILABILITY_AVAILABLE,
            'current_latitude' => fake()->latitude(6.8, 7.1),
            'current_longitude' => fake()->longitude(125.2, 125.4),
            'is_approved' => true,
            'approved_at' => now(),
        ];
    }

    /**
     * A volunteer who has registered but is still waiting for CDRRMO approval.
     */
    public function pending(): static
    {
        return $this->state(fn () => [
            'is_approved' => false,
            'approved_at' => null,
            'availability_status' => VolunteerResponder::AVAILABILITY_UNAVAILABLE,
        ]);
    }

    public function at(float $lat, float $lng): static
    {
        return $this->state(fn () => [
            'current_latitude' => $lat,
            'current_longitude' => $lng,
        ]);
    }

    public function unavailable(string $status = VolunteerResponder::AVAILABILITY_UNAVAILABLE): static
    {
        return $this->state(fn () => ['availability_status' => $status]);
    }
}
