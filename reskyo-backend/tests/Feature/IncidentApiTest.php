<?php

namespace Tests\Feature;

use App\Events\IncidentDispatched;
use App\Models\Dispatch;
use App\Models\EmergencyIncident;
use App\Models\IncidentType;
use App\Models\User;
use App\Models\VolunteerResponder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class IncidentApiTest extends TestCase
{
    use RefreshDatabase;

    private function cdrrmo(): User
    {
        return User::factory()->create(['role' => User::ROLE_CDRRMO]);
    }

    private function resident(): User
    {
        return User::factory()->create(['role' => User::ROLE_RESIDENT]);
    }

    public function test_auth_register_login_logout(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'New Resident',
            'email' => 'new@reskyo.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'resident',
            'phone' => '09171234567',
        ]);

        $response->assertStatus(201)->assertJsonStructure(['token', 'user']);

        $login = $this->postJson('/api/auth/login', [
            'email' => 'new@reskyo.test',
            'password' => 'password',
        ]);
        $login->assertOk()->assertJsonStructure(['token', 'user']);

        $token = $login->json('token');
        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();
    }

    public function test_device_token_registration(): void
    {
        $user = $this->resident();
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->postJson('/api/device-tokens', [
            'token' => 'fcm-device-token-abc123',
            'platform' => 'android',
        ])->assertOk();

        $this->assertDatabaseHas('device_tokens', [
            'user_id' => $user->id,
            'token' => 'fcm-device-token-abc123',
        ]);
    }

    public function test_incident_submission_is_idempotent_by_client_reference(): void
    {
        $user = $this->resident();
        $token = $user->createToken('test')->plainTextToken;
        $type = IncidentType::factory()->create();

        $payload = [
            'client_reference' => 'a1b2c3d4-0000-0000-0000-000000000001',
            'incident_type_id' => $type->id,
            'description' => 'Fire near the market',
            'latitude' => 6.822,
            'longitude' => 125.3245,
        ];

        $first = $this->withToken($token)->postJson('/api/incidents', $payload)->assertStatus(201);
        $second = $this->withToken($token)->postJson('/api/incidents', $payload)->assertStatus(200);

        $this->assertSame($first->json('incident.id'), $second->json('incident.id'));
        $this->assertSame(1, EmergencyIncident::where('client_reference', $payload['client_reference'])->count());
    }

    public function test_responder_can_report_an_incident_they_witness(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_VOLUNTEER_RESPONDER]);
        VolunteerResponder::factory()->create(['user_id' => $user->id]);
        $token = $user->createToken('test')->plainTextToken;
        $type = IncidentType::factory()->create();

        $response = $this->withToken($token)->postJson('/api/incidents', [
            'client_reference' => 'a1b2c3d4-0000-0000-0000-000000000042',
            'incident_type_id' => $type->id,
            'description' => 'Vehicular collision witnessed while patrolling.',
            'latitude' => 6.822,
            'longitude' => 125.3245,
        ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('emergency_incidents', [
            'client_reference' => 'a1b2c3d4-0000-0000-0000-000000000042',
            'reporter_id' => $user->id,
            'status' => EmergencyIncident::STATUS_PENDING_VERIFICATION,
        ]);
    }

    public function test_verify_and_dispatch_only_for_cdrrmo_and_creates_dispatches(): void
    {
        Event::fake([IncidentDispatched::class]);

        $lat = 6.822;
        $lng = 125.3245;
        VolunteerResponder::factory()->at($lat + 0.001, $lng + 0.001)->create();

        $resident = $this->resident();
        $incident = EmergencyIncident::factory()->at($lat, $lng)->create(['reporter_id' => $resident->id]);

        // Resident must not be able to verify.
        $residentToken = $resident->createToken('test')->plainTextToken;
        $this->withToken($residentToken)
            ->postJson("/api/incidents/{$incident->id}/verify-and-dispatch")
            ->assertForbidden();

        // CDRRMO verifies -> dispatches created, incident dispatched.
        $cdrrmo = $this->cdrrmo();
        $cdrrmoToken = $cdrrmo->createToken('test')->plainTextToken;

        $response = $this->withToken($cdrrmoToken)
            ->postJson("/api/incidents/{$incident->id}/verify-and-dispatch")
            ->assertOk();

        $this->assertSame(1, $response->json('dispatched'));
        $this->assertDatabaseHas('emergency_incidents', [
            'id' => $incident->id,
            'status' => EmergencyIncident::STATUS_DISPATCHED,
            'verified_by' => $cdrrmo->id,
        ]);
        $this->assertDatabaseHas('incident_updates', [
            'incident_id' => $incident->id,
            'event_type' => 'incident_verified',
        ]);

        Event::assertDispatched(IncidentDispatched::class);
    }

    public function test_responder_can_accept_dispatch_and_complete_incident(): void
    {
        $lat = 6.822;
        $lng = 125.3245;

        $responderUser = User::factory()->create(['role' => User::ROLE_VOLUNTEER_RESPONDER]);
        VolunteerResponder::factory()->at($lat + 0.001, $lng + 0.001)->create(['user_id' => $responderUser->id]);

        $resident = $this->resident();
        $incident = EmergencyIncident::factory()->at($lat, $lng)->create(['reporter_id' => $resident->id]);

        $cdrrmo = $this->cdrrmo();
        $this->withToken($cdrrmo->createToken('test')->plainTextToken)
            ->postJson("/api/incidents/{$incident->id}/verify-and-dispatch")
            ->assertOk();

        $dispatch = Dispatch::where('incident_id', $incident->id)->firstOrFail();
        $responderToken = $responderUser->createToken('test')->plainTextToken;

        // Accept.
        $this->withToken($responderToken)
            ->patchJson("/api/dispatches/{$dispatch->id}", ['status' => Dispatch::STATUS_ACCEPTED])
            ->assertOk();

        $this->assertDatabaseHas('dispatches', ['id' => $dispatch->id, 'status' => Dispatch::STATUS_ACCEPTED]);
        $this->assertDatabaseHas('incident_updates', [
            'incident_id' => $incident->id,
            'event_type' => 'dispatch_accepted',
        ]);

        // En route -> on scene -> complete.
        $this->withToken($responderToken)->patchJson("/api/dispatches/{$dispatch->id}", ['status' => Dispatch::STATUS_EN_ROUTE])->assertOk();
        $this->withToken($responderToken)->patchJson("/api/dispatches/{$dispatch->id}", ['status' => Dispatch::STATUS_ARRIVED_ON_SCENE])->assertOk();
        $this->withToken($responderToken)->patchJson("/api/dispatches/{$dispatch->id}", ['status' => Dispatch::STATUS_INCIDENT_COMPLETED])->assertOk();

        $this->assertDatabaseHas('emergency_incidents', [
            'id' => $incident->id,
            'status' => EmergencyIncident::STATUS_RESOLVED,
        ]);
    }

    public function test_responder_cannot_update_others_dispatch(): void
    {
        $lat = 6.822;
        $lng = 125.3245;

        VolunteerResponder::factory()->at($lat + 0.001, $lng + 0.001)->create(); // responder A
        $otherUser = User::factory()->create(['role' => User::ROLE_VOLUNTEER_RESPONDER]);
        // Responder B is stationed far away, so only A receives this dispatch.
        VolunteerResponder::factory()->at(7.5, 126.5)->create(['user_id' => $otherUser->id]); // responder B

        $incident = EmergencyIncident::factory()->at($lat, $lng)->create(['reporter_id' => $this->resident()->id]);
        $cdrrmo = $this->cdrrmo();
        $this->withToken($cdrrmo->createToken('test')->plainTextToken)
            ->postJson("/api/incidents/{$incident->id}/verify-and-dispatch")
            ->assertOk();

        $dispatchA = Dispatch::where('incident_id', $incident->id)->orderBy('id')->firstOrFail();

        $this->withToken($otherUser->createToken('test')->plainTextToken)
            ->patchJson("/api/dispatches/{$dispatchA->id}", ['status' => Dispatch::STATUS_ACCEPTED])
            ->assertForbidden();
    }

    public function test_responder_availability_and_location_updates(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_VOLUNTEER_RESPONDER]);
        VolunteerResponder::factory()->create(['user_id' => $user->id]);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->patchJson('/api/responders/me/availability', [
            'availability_status' => 'currently_responding',
        ])->assertOk()->assertJsonPath('volunteer_responder.availability_status', 'currently_responding');

        $this->withToken($token)->patchJson('/api/responders/me/location', [
            'latitude' => 6.094,
            'longitude' => 125.175,
        ])->assertOk();

        $this->assertDatabaseHas('responder_locations', [
            'latitude' => 6.094,
            'longitude' => 125.175,
        ]);
    }
}
