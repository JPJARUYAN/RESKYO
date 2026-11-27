<?php

namespace Tests\Feature;

use App\Models\DeviceToken;
use App\Models\Dispatch;
use App\Models\EmergencyIncident;
use App\Models\IncidentType;
use App\Models\Notification;
use App\Models\User;
use App\Models\VolunteerResponder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * End-to-end run of the whole dispatch lifecycle on one thread:
 * resident submits (with a simulated flaky-network retry) -> CDRRMO verifies
 * -> nearest responder matched -> push + SMS attempted -> responder accepts
 * -> resident tracking screen reflects the flow -> incident resolved.
 */
class IntegrationFlowTest extends TestCase
{
    use RefreshDatabase;

    private const LAT = 6.822;

    private const LNG = 125.3245;

    protected function setUp(): void
    {
        parent::setUp();

        // Stub the FCM transport so no real Firebase calls are made; the real
        // NotificationService adapter then records push rows as "sent".
        $this->app->instance('firebase.messaging', new class {
            public function send($message): string
            {
                return 'projects/reskyo-7989d/messages/0:test-message-id';
            }
        });

        // SMS is disabled in the testing env; fake HTTP anyway so any stray
        // call never leaves the machine.
        Http::fake();
    }

    public function test_full_flow_from_resident_submission_to_resolution(): void
    {
        $type = IncidentType::factory()->create(['name' => 'Medical Emergency', 'slug' => 'medical_emergency']);

        $resident = User::factory()->create(['role' => User::ROLE_RESIDENT]);
        $residentToken = $resident->createToken('test')->plainTextToken;

        // 1) Resident submits online -> 201.
        $payload = [
            'client_reference' => 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb',
            'incident_type_id' => $type->id,
            'description' => 'Patient collapsed at the market with labored breathing.',
            'latitude' => self::LAT,
            'longitude' => self::LNG,
        ];

        $first = $this->withToken($residentToken)->postJson('/api/incidents', $payload)->assertStatus(201);
        $incidentId = $first->json('incident.id');
        $this->assertSame('pending_verification', $first->json('incident.status'));

        // 2) Simulated offline retry (flaky network) -> same incident, no duplicate.
        $retry = $this->withToken($residentToken)->postJson('/api/incidents', $payload, [
            'X-Idempotency-Key' => $payload['client_reference'],
        ])->assertStatus(200);

        $this->assertSame($incidentId, $retry->json('incident.id'));
        $this->assertSame(1, EmergencyIncident::where('client_reference', $payload['client_reference'])->count());

        // 3) A nearby available responder with a registered FCM token.
        $responderUser = User::factory()->create(['role' => User::ROLE_VOLUNTEER_RESPONDER]);
        VolunteerResponder::factory()->at(self::LAT + 0.001, self::LNG + 0.001)->create(['user_id' => $responderUser->id]);
        DeviceToken::create([
            'user_id' => $responderUser->id,
            'token' => 'fcm-device-token-integration',
            'platform' => 'android',
        ]);

        // 4) CDRRMO verifies -> nearest responder matched and dispatched.
        $cdrrmo = User::factory()->create(['role' => User::ROLE_CDRRMO]);
        $verify = $this->withToken($cdrrmo->createToken('test')->plainTextToken)
            ->postJson("/api/incidents/{$incidentId}/verify-and-dispatch")
            ->assertOk();

        $this->assertSame(1, $verify->json('dispatched'));
        $dispatches = $verify->json('incident.dispatches');
        $this->assertCount(1, $dispatches);
        $this->assertSame($responderUser->id, $dispatches[0]['volunteer_responder']['user']['id']);
        $this->assertSame(Dispatch::STATUS_ASSIGNED, $dispatches[0]['status']);

        // 5) Notifications attempted: push delivered, SMS recorded as failed
        //    because the optional SMS channel is disabled in testing.
        $this->assertDatabaseHas('notifications', [
            'user_id' => $responderUser->id,
            'channel' => Notification::CHANNEL_PUSH,
            'status' => 'sent',
        ]);

        // SMS rows carry no user_id (they target a phone number, not an
        // account), so the row is looked up by channel alone.
        $sms = Notification::where('channel', Notification::CHANNEL_SMS)->firstOrFail();
        $this->assertNull($sms->user_id);
        $this->assertSame('failed', $sms->status);
        $this->assertStringContainsString('No SMS provider configured', $sms->metadata['failure_reason']);

        // 6) Responder accepts -> resident tracking screen sees "dispatched".
        $dispatch = Dispatch::where('incident_id', $incidentId)->firstOrFail();
        $responderToken = $responderUser->createToken('test')->plainTextToken;

        $this->withToken($responderToken)
            ->patchJson("/api/dispatches/{$dispatch->id}", ['status' => Dispatch::STATUS_ACCEPTED])
            ->assertOk();

        $tracking = $this->withToken($residentToken)->getJson('/api/incidents')->assertOk();
        $incidentAfterAccept = collect($tracking->json('incidents'))->firstWhere('id', $incidentId);
        $this->assertSame(EmergencyIncident::STATUS_DISPATCHED, $incidentAfterAccept['status']);

        // 7) Responder works the incident to completion -> resident sees resolved.
        foreach ([
            Dispatch::STATUS_EN_ROUTE,
            Dispatch::STATUS_ARRIVED_ON_SCENE,
            Dispatch::STATUS_OPERATION_ONGOING,
            Dispatch::STATUS_INCIDENT_COMPLETED,
        ] as $status) {
            $this->withToken($responderToken)
                ->patchJson("/api/dispatches/{$dispatch->id}", ['status' => $status])
                ->assertOk();
        }

        $tracking = $this->withToken($residentToken)->getJson('/api/incidents')->assertOk();
        $incidentAfterResolve = collect($tracking->json('incidents'))->firstWhere('id', $incidentId);
        $this->assertSame(EmergencyIncident::STATUS_RESOLVED, $incidentAfterResolve['status']);

        // The audit trail is complete for the panel.
        $this->assertDatabaseHas('incident_updates', ['incident_id' => $incidentId, 'event_type' => 'report_submitted']);
        $this->assertDatabaseHas('incident_updates', ['incident_id' => $incidentId, 'event_type' => 'incident_verified']);
        $this->assertDatabaseHas('incident_updates', ['incident_id' => $incidentId, 'event_type' => 'dispatch_accepted']);
        $this->assertDatabaseHas('incident_updates', ['incident_id' => $incidentId, 'event_type' => 'incident_resolved']);
    }
}
