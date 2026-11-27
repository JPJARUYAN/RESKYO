<?php

namespace Tests\Feature;

use App\Models\EmergencyIncident;
use App\Models\IncidentType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IncidentValidationTest extends TestCase
{
    use RefreshDatabase;

    private function residentToken(): string
    {
        return User::factory()->create(['role' => User::ROLE_RESIDENT])->createToken('test')->plainTextToken;
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'client_reference' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
            'incident_type_id' => IncidentType::factory()->create()->id,
            'description' => 'A valid description long enough to pass validation.',
            'latitude' => 6.822,
            'longitude' => 125.3245,
        ], $overrides);
    }

    public function test_missing_description_is_rejected(): void
    {
        $this->withToken($this->residentToken())
            ->postJson('/api/incidents', $this->validPayload(['description' => '']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('description');
    }

    public function test_out_of_range_coordinates_are_rejected(): void
    {
        $this->withToken($this->residentToken())
            ->postJson('/api/incidents', $this->validPayload(['latitude' => 95]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('latitude');

        $this->withToken($this->residentToken())
            ->postJson('/api/incidents', $this->validPayload(['longitude' => 181]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('longitude');
    }

    public function test_non_uuid_client_reference_is_rejected(): void
    {
        $this->withToken($this->residentToken())
            ->postJson('/api/incidents', $this->validPayload(['client_reference' => 'not-a-uuid']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('client_reference');
    }

    public function test_unknown_incident_type_is_rejected(): void
    {
        $this->withToken($this->residentToken())
            ->postJson('/api/incidents', $this->validPayload(['incident_type_id' => 9999]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('incident_type_id');
    }

    public function test_unauthenticated_submission_is_rejected(): void
    {
        $this->postJson('/api/incidents', $this->validPayload())->assertStatus(401);
    }

    public function test_cdrrmo_incident_index_lists_all_incidents(): void
    {
        EmergencyIncident::factory()->at(6.822, 125.3245)->create([
            'reporter_id' => User::factory()->create(['role' => User::ROLE_RESIDENT])->id,
        ]);
        EmergencyIncident::factory()->at(6.1, 125.2)->create([
            'reporter_id' => User::factory()->create(['role' => User::ROLE_RESIDENT])->id,
        ]);

        $cdrrmo = User::factory()->create(['role' => User::ROLE_CDRRMO]);

        $response = $this->withToken($cdrrmo->createToken('test')->plainTextToken)
            ->getJson('/api/incidents')
            ->assertOk();

        $this->assertCount(2, $response->json('incidents'));
    }
}
