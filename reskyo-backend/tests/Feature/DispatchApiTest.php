<?php

namespace Tests\Feature;

use App\Models\Dispatch;
use App\Models\EmergencyIncident;
use App\Models\User;
use App\Models\VolunteerResponder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DispatchApiTest extends TestCase
{
    use RefreshDatabase;

    private const LAT = 6.822;

    private const LNG = 125.3245;

    /**
     * Creates a resident report, verifies it as CDRRMO against one nearby
     * responder, and returns the responder's dispatch + user.
     *
     * @return array{0: Dispatch, 1: User}
     */
    private function dispatchedIncidentWithResponder(): array
    {
        $responderUser = User::factory()->create(['role' => User::ROLE_VOLUNTEER_RESPONDER]);
        VolunteerResponder::factory()->at(self::LAT + 0.001, self::LNG + 0.001)->create(['user_id' => $responderUser->id]);

        $incident = EmergencyIncident::factory()->at(self::LAT, self::LNG)->create([
            'reporter_id' => User::factory()->create(['role' => User::ROLE_RESIDENT])->id,
        ]);

        $cdrrmo = User::factory()->create(['role' => User::ROLE_CDRRMO]);
        $this->withToken($cdrrmo->createToken('test')->plainTextToken)
            ->postJson("/api/incidents/{$incident->id}/verify-and-dispatch")
            ->assertOk();

        return [Dispatch::where('incident_id', $incident->id)->firstOrFail(), $responderUser];
    }

    private function advanceToComplete(string $token, Dispatch $dispatch): void
    {
        foreach ([
            Dispatch::STATUS_ACCEPTED,
            Dispatch::STATUS_EN_ROUTE,
            Dispatch::STATUS_ARRIVED_ON_SCENE,
            Dispatch::STATUS_OPERATION_ONGOING,
            Dispatch::STATUS_INCIDENT_COMPLETED,
        ] as $status) {
            $this->withToken($token)
                ->patchJson("/api/dispatches/{$dispatch->id}", ['status' => $status])
                ->assertOk();
        }
    }

    public function test_responder_can_decline_an_assignment(): void
    {
        [$dispatch, $responderUser] = $this->dispatchedIncidentWithResponder();

        $this->withToken($responderUser->createToken('test')->plainTextToken)
            ->patchJson("/api/dispatches/{$dispatch->id}", ['status' => Dispatch::STATUS_DECLINED])
            ->assertOk();

        $this->assertDatabaseHas('dispatches', [
            'id' => $dispatch->id,
            'status' => Dispatch::STATUS_DECLINED,
            'acknowledged_at' => null,
        ]);
        $this->assertNotNull($dispatch->fresh()->completed_at);
        $this->assertDatabaseHas('incident_updates', [
            'incident_id' => $dispatch->incident_id,
            'event_type' => 'dispatch_declined',
        ]);

        // A single decline does not resolve the incident on its own.
        $this->assertDatabaseHas('emergency_incidents', [
            'id' => $dispatch->incident_id,
            'status' => EmergencyIncident::STATUS_DISPATCHED,
        ]);
    }

    public function test_invalid_status_value_is_rejected(): void
    {
        [$dispatch, $responderUser] = $this->dispatchedIncidentWithResponder();

        $this->withToken($responderUser->createToken('test')->plainTextToken)
            ->patchJson("/api/dispatches/{$dispatch->id}", ['status' => 'not_a_status'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');

        $this->assertDatabaseHas('dispatches', ['id' => $dispatch->id, 'status' => Dispatch::STATUS_ASSIGNED]);
    }

    public function test_illegal_transition_is_rejected(): void
    {
        [$dispatch, $responderUser] = $this->dispatchedIncidentWithResponder();

        // assigned -> en_route skips accept.
        $this->withToken($responderUser->createToken('test')->plainTextToken)
            ->patchJson("/api/dispatches/{$dispatch->id}", ['status' => Dispatch::STATUS_EN_ROUTE])
            ->assertStatus(422)
            ->assertJsonPath('message', "Invalid dispatch status transition from 'assigned' to 'en_route'.");

        $this->assertDatabaseHas('dispatches', ['id' => $dispatch->id, 'status' => Dispatch::STATUS_ASSIGNED]);
    }

    public function test_incident_resolves_only_after_every_responder_finishes(): void
    {
        $responderA = User::factory()->create(['role' => User::ROLE_VOLUNTEER_RESPONDER]);
        VolunteerResponder::factory()->at(self::LAT + 0.001, self::LNG + 0.001)->create(['user_id' => $responderA->id]);
        $responderB = User::factory()->create(['role' => User::ROLE_VOLUNTEER_RESPONDER]);
        VolunteerResponder::factory()->at(self::LAT + 0.001, self::LNG + 0.001)->create(['user_id' => $responderB->id]);

        $incident = EmergencyIncident::factory()->at(self::LAT, self::LNG)->create([
            'reporter_id' => User::factory()->create(['role' => User::ROLE_RESIDENT])->id,
        ]);

        $cdrrmo = User::factory()->create(['role' => User::ROLE_CDRRMO]);
        $this->withToken($cdrrmo->createToken('test')->plainTextToken)
            ->postJson("/api/incidents/{$incident->id}/verify-and-dispatch")
            ->assertOk();

        $this->assertSame(2, Dispatch::where('incident_id', $incident->id)->count());

        $responderAId = VolunteerResponder::where('user_id', $responderA->id)->value('id');
        $responderBId = VolunteerResponder::where('user_id', $responderB->id)->value('id');

        $dispatchA = Dispatch::where('incident_id', $incident->id)->where('volunteer_responder_id', $responderAId)->firstOrFail();
        $dispatchB = Dispatch::where('incident_id', $incident->id)->where('volunteer_responder_id', $responderBId)->firstOrFail();

        $tokenA = $responderA->createToken('test')->plainTextToken;
        $tokenB = $responderB->createToken('test')->plainTextToken;

        // Responder A finishes first; B is still active -> incident stays dispatched.
        $this->advanceToComplete($tokenA, $dispatchA);

        $this->assertDatabaseHas('emergency_incidents', [
            'id' => $incident->id,
            'status' => EmergencyIncident::STATUS_DISPATCHED,
        ]);

        // B finishes too -> incident resolves.
        $this->advanceToComplete($tokenB, $dispatchB);

        $this->assertDatabaseHas('emergency_incidents', [
            'id' => $incident->id,
            'status' => EmergencyIncident::STATUS_RESOLVED,
        ]);
        $this->assertDatabaseHas('incident_updates', [
            'incident_id' => $incident->id,
            'event_type' => 'incident_resolved',
        ]);
    }
}
