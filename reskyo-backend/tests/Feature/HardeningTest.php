<?php

namespace Tests\Feature;

use App\Models\Dispatch;
use App\Models\EmergencyIncident;
use App\Models\IncidentType;
use App\Models\Notification;
use App\Models\User;
use App\Models\VolunteerResponder;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Chapter II hardening: Digos-only reports, idempotent retries, responder data
 * isolation, spatial sync, and resilient SMS delivery.
 */
class HardeningTest extends TestCase
{
    use RefreshDatabase;

    private const LAT = 6.822;

    private const LNG = 125.3245;

    private function resident(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_RESIDENT,
            'is_active' => true,
        ]);
    }

    private function useGateway(): void
    {
        config([
            'services.twilio.sid' => null,
            'services.twilio.token' => null,
            'services.twilio.from' => null,
            'services.sms_gateway.enabled' => true,
            'services.sms_gateway.url' => 'https://api.sms-gate.app/3rdparty/v1/messages',
            'services.sms_gateway.username' => 'gateway-user',
            'services.sms_gateway.password' => 'gateway-pass',
        ]);
    }

    private function incidentPayload(array $overrides = []): array
    {
        return array_merge([
            'incident_type_id' => IncidentType::factory()->create()->id,
            'description' => 'Fire near the public market',
            'latitude' => self::LAT,
            'longitude' => self::LNG,
        ], $overrides);
    }

    public function test_reports_outside_digos_city_are_rejected(): void
    {
        $this->withToken($this->resident()->createToken('test')->plainTextToken)
            ->postJson('/api/incidents', $this->incidentPayload([
                'client_reference' => 'a1b2c3d4-0000-0000-0000-000000000010',
                'latitude' => 14.5995,
                'longitude' => 120.9842,
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['latitude', 'longitude']);

        $this->assertSame(0, EmergencyIncident::count());
    }

    public function test_idempotency_key_header_is_validated_and_replayed(): void
    {
        $user = $this->resident();
        $token = $user->createToken('test')->plainTextToken;
        $payload = $this->incidentPayload();
        $key = 'a1b2c3d4-0000-0000-0000-000000000011';

        $first = $this->withToken($token)
            ->withHeader('X-Idempotency-Key', $key)
            ->postJson('/api/incidents', $payload)
            ->assertCreated();

        $second = $this->withToken($token)
            ->withHeader('X-Idempotency-Key', $key)
            ->postJson('/api/incidents', $payload)
            ->assertOk();

        $this->assertSame($first->json('incident.id'), $second->json('incident.id'));
        $this->assertSame(1, EmergencyIncident::where('client_reference', $key)->count());
    }

    public function test_invalid_idempotency_key_header_is_rejected(): void
    {
        $this->withToken($this->resident()->createToken('test')->plainTextToken)
            ->withHeader('X-Idempotency-Key', 'not-a-uuid')
            ->postJson('/api/incidents', $this->incidentPayload())
            ->assertStatus(422)
            ->assertJsonValidationErrors(['client_reference']);

        $this->assertSame(0, EmergencyIncident::count());
    }

    public function test_responders_can_only_read_incidents_assigned_to_them(): void
    {
        $assignedResponder = VolunteerResponder::factory()->create();
        $otherResponder = VolunteerResponder::factory()->create();

        $assignedIncident = EmergencyIncident::factory()->at(self::LAT, self::LNG)->create();
        Dispatch::create([
            'incident_id' => $assignedIncident->id,
            'volunteer_responder_id' => $assignedResponder->id,
            'status' => Dispatch::STATUS_ASSIGNED,
            'assigned_at' => now(),
        ]);

        $unrelatedIncident = EmergencyIncident::factory()->at(self::LAT, self::LNG)->create();

        $this->withToken($assignedResponder->user->createToken('test')->plainTextToken)
            ->getJson("/api/incidents/{$assignedIncident->id}")
            ->assertOk();

        $this->withToken($assignedResponder->user->createToken('test')->plainTextToken)
            ->getJson("/api/incidents/{$unrelatedIncident->id}")
            ->assertForbidden();

        $this->withToken($otherResponder->user->createToken('test')->plainTextToken)
            ->getJson("/api/incidents/{$assignedIncident->id}")
            ->assertForbidden();
    }

    public function test_spatial_point_tracks_coordinate_corrections(): void
    {
        $incident = EmergencyIncident::factory()->at(self::LAT, self::LNG)->create();

        $incident->update([
            'latitude' => 6.8300,
            'longitude' => 125.3300,
        ]);

        $point = DB::table('emergency_incidents')
            ->where('id', $incident->id)
            ->selectRaw('ST_X(location) AS x, ST_Y(location) AS y')
            ->first();

        $this->assertEqualsWithDelta(125.3300, (float) $point->x, 0.00001);
        $this->assertEqualsWithDelta(6.8300, (float) $point->y, 0.00001);
    }

    public function test_failed_sms_is_retried_and_then_sent(): void
    {
        $this->useGateway();

        Http::fakeSequence()
            ->push('SIM has no load', 503)
            ->push(['id' => 'gw-retried-1', 'state' => 'Pending'], 202);

        $service = app(NotificationService::class);
        $notification = $service->sendSms('09171234567', 'RESKYO retry test');

        $this->assertSame('failed', $notification->status);
        $this->assertSame(1, $notification->attempts);
        $this->assertNotNull($notification->next_retry_at);
        $this->assertNull($notification->dead_lettered_at);

        $notification->update(['next_retry_at' => now()->subMinute()]);
        $stats = $service->retryDueSms();

        $notification->refresh();
        $this->assertSame(1, $stats['retried']);
        $this->assertSame(1, $stats['sent']);
        $this->assertSame('sent', $notification->status);
        $this->assertSame(2, $notification->attempts);
        $this->assertSame('gw-retried-1', $notification->metadata['provider_message_id']);
        $this->assertNull($notification->next_retry_at);
    }

    public function test_sms_is_dead_lettered_after_the_attempt_limit(): void
    {
        $this->useGateway();

        Http::fake([
            'api.sms-gate.app/*' => Http::response('SIM has no load', 503),
        ]);

        $service = app(NotificationService::class);
        $notification = $service->sendSms('09171234567', 'RESKYO dead letter test');

        foreach ([2, 3] as $attempt) {
            $notification->update(['next_retry_at' => now()->subMinute()]);
            $stats = $service->retryDueSms();
            $notification->refresh();

            $this->assertSame(1, $stats['retried']);
            $this->assertSame($attempt, $notification->attempts);
        }

        $this->assertSame('failed', $notification->status);
        $this->assertNotNull($notification->dead_lettered_at);
        $this->assertNull($notification->next_retry_at);
        $this->assertStringContainsString('HTTP 503', $notification->last_error);

        // A dead-lettered row is never picked up again.
        $this->assertSame(0, $service->retryDueSms()['retried']);
        $this->assertSame(3, Notification::whereKey($notification->id)->value('attempts'));
    }
}
