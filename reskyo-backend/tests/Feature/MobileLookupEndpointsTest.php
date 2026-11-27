<?php

namespace Tests\Feature;

use App\Models\Barangay;
use App\Models\Dispatch;
use App\Models\EmergencyIncident;
use App\Models\IncidentType;
use App\Models\User;
use App\Models\VolunteerResponder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileLookupEndpointsTest extends TestCase
{
    use RefreshDatabase;

    private function tokenFor(User $user): string
    {
        return $user->createToken('test')->plainTextToken;
    }

    public function test_incident_types_and_barangays_are_available(): void
    {
        IncidentType::factory()->create(['name' => 'Fire', 'slug' => 'fire']);
        Barangay::factory()->create(['name' => 'Digos Proper']);

        $user = User::factory()->create(['role' => User::ROLE_RESIDENT]);
        $token = $this->tokenFor($user);

        $this->withToken($token)->getJson('/api/incident-types')
            ->assertOk()
            ->assertJsonPath('incident_types.0.name', 'Fire');

        $this->withToken($token)->getJson('/api/barangays')
            ->assertOk()
            ->assertJsonPath('barangays.0.name', 'Digos Proper');
    }

    public function test_incident_list_is_scoped_to_the_reporter(): void
    {
        $reporter = User::factory()->create(['role' => User::ROLE_RESIDENT]);
        $other = User::factory()->create(['role' => User::ROLE_RESIDENT]);
        $type = IncidentType::factory()->create();

        EmergencyIncident::factory()->at(6.822, 125.3245)->create([
            'incident_type_id' => $type->id,
            'reporter_id' => $reporter->id,
        ]);
        EmergencyIncident::factory()->at(6.1, 125.2)->create([
            'incident_type_id' => $type->id,
            'reporter_id' => $other->id,
        ]);

        $response = $this->withToken($this->tokenFor($reporter))->getJson('/api/incidents')->assertOk();

        $this->assertCount(1, $response->json('incidents'));
        $this->assertSame($reporter->id, $response->json('incidents.0.reporter_id'));
    }

    public function test_dispatch_list_returns_only_the_responders_assignments(): void
    {
        $lat = 6.822;
        $lng = 125.3245;

        $responderUser = User::factory()->create(['role' => User::ROLE_VOLUNTEER_RESPONDER]);
        $responder = VolunteerResponder::factory()->at($lat, $lng)->create(['user_id' => $responderUser->id]);
        $otherResponder = VolunteerResponder::factory()->at($lat, $lng)->create();

        $reporter = User::factory()->create(['role' => User::ROLE_RESIDENT]);
        $incident = EmergencyIncident::factory()->at($lat, $lng)->create(['reporter_id' => $reporter->id]);

        Dispatch::create([
            'incident_id' => $incident->id,
            'volunteer_responder_id' => $responder->id,
            'status' => Dispatch::STATUS_ASSIGNED,
            'assigned_at' => now(),
        ]);
        Dispatch::create([
            'incident_id' => $incident->id,
            'volunteer_responder_id' => $otherResponder->id,
            'status' => Dispatch::STATUS_ASSIGNED,
            'assigned_at' => now(),
        ]);

        $response = $this->withToken($this->tokenFor($responderUser))
            ->getJson('/api/dispatches')
            ->assertOk();

        $dispatches = $response->json('dispatches');
        $this->assertCount(1, $dispatches);
        $this->assertSame($responder->id, $dispatches[0]['volunteer_responder_id']);
        $this->assertSame($incident->id, $dispatches[0]['incident']['id']);
    }

    public function test_dispatch_list_requires_responder_role(): void
    {
        $resident = User::factory()->create(['role' => User::ROLE_RESIDENT]);

        $this->withToken($this->tokenFor($resident))
            ->getJson('/api/dispatches')
            ->assertForbidden();
    }

    public function test_incident_upload_honors_idempotency_header(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_RESIDENT]);
        $type = IncidentType::factory()->create();
        $token = $this->tokenFor($user);

        $payload = [
            'client_reference' => '11111111-1111-4111-8111-111111111111',
            'incident_type_id' => $type->id,
            'description' => 'Heavy rain flooding the street.',
            'latitude' => 6.822,
            'longitude' => 125.3245,
        ];

        $first = $this->withToken($token)
            ->postJson('/api/incidents', $payload, ['X-Idempotency-Key' => '11111111-1111-4111-8111-111111111111'])
            ->assertStatus(201);

        $second = $this->withToken($token)
            ->postJson('/api/incidents', $payload, ['X-Idempotency-Key' => '11111111-1111-4111-8111-111111111111'])
            ->assertStatus(200);

        $this->assertSame($first->json('incident.id'), $second->json('incident.id'));
        $this->assertSame(1, EmergencyIncident::where('client_reference', '11111111-1111-4111-8111-111111111111')->count());
    }
}
