<?php

namespace Tests\Feature;

use App\Models\Barangay;
use App\Models\EmergencyIncident;
use App\Models\IncidentType;
use App\Models\Notification;
use App\Models\Resident;
use App\Models\User;
use App\Models\VolunteerResponder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Chapter II 2.5.1.16 — SMS Gateway and Offline Report Processing.
 *
 * A resident with no mobile data texts a report to the CDRRMO. The Android
 * gateway forwards it to the signed webhook, which stores it as a normal
 * pending-verification incident that the dashboard can verify and dispatch.
 */
class SmsInboundTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-inbound-token';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.sms_gateway.inbound_token' => self::TOKEN]);

        IncidentType::factory()->create(['name' => 'Fire', 'slug' => 'fire']);
        IncidentType::factory()->create(['name' => 'Medical Emergency', 'slug' => 'medical-emergency']);
        IncidentType::factory()->create(['name' => 'Other', 'slug' => 'other']);
    }

    private function send(array $payload, ?string $token = self::TOKEN)
    {
        $url = '/api/sms/inbound'.($token !== null ? '?token='.urlencode($token) : '');

        return $this->postJson($url, $payload);
    }

    public function test_the_webhook_is_disabled_when_no_token_is_configured(): void
    {
        config(['services.sms_gateway.inbound_token' => '']);

        $this->postJson('/api/sms/inbound', [
            'sender' => '+639171234567',
            'body' => 'RESKYO|fire|6.822|125.3245|Fire near the market',
        ])->assertStatus(503);

        $this->assertSame(0, EmergencyIncident::count());
    }

    public function test_a_missing_or_wrong_token_is_rejected(): void
    {
        $this->send([
            'sender' => '+639171234567',
            'body' => 'RESKYO|fire|6.822|125.3245|Fire near the market',
        ], null)->assertStatus(401);

        $this->send([
            'sender' => '+639171234567',
            'body' => 'RESKYO|fire|6.822|125.3245|Fire near the market',
        ], 'wrong-token')->assertStatus(401);

        $this->assertSame(0, EmergencyIncident::count());
    }

    public function test_the_header_token_is_accepted(): void
    {
        $this->withHeader('X-SMS-Gateway-Token', self::TOKEN)
            ->postJson('/api/sms/inbound', [
                'sender' => '+639171234567',
                'body' => 'RESKYO|fire|6.822|125.3245|Fire near the market',
            ])->assertCreated();
    }

    public function test_a_structured_sms_creates_a_pending_verification_incident(): void
    {
        $response = $this->send([
            'id' => 'gw-1001',
            'sender' => '+639171234567',
            'body' => 'RESKYO|fire|6.82200|125.324500|Fire near the market',
            'receivedAt' => '2026-11-04T08:30:00+08:00',
        ]);

        $response->assertCreated()->assertJson([
            'ok' => true,
            'created' => true,
        ]);

        $incident = EmergencyIncident::sole();

        $this->assertSame(EmergencyIncident::STATUS_PENDING_VERIFICATION, $incident->status);
        $this->assertSame(EmergencyIncident::SOURCE_SMS, $incident->source);
        $this->assertSame('gw-1001', $incident->source_reference);
        $this->assertEqualsWithDelta(6.822, (float) $incident->latitude, 0.00001);
        $this->assertEqualsWithDelta(125.3245, (float) $incident->longitude, 0.00001);
        $this->assertSame('Fire near the market', $incident->description);
        $this->assertSame('fire', $incident->incidentType->slug);

        $this->assertDatabaseHas('incident_updates', [
            'incident_id' => $incident->id,
            'event_type' => 'report_submitted',
        ]);

        $this->assertDatabaseHas('notifications', [
            'channel' => Notification::CHANNEL_SMS,
            'status' => 'received',
        ]);
    }

    public function test_a_human_readable_sms_is_parsed_for_type_and_coordinates(): void
    {
        $this->send([
            'sender' => '+639171234567',
            'body' => 'RESKYO FIRE 6.82200, 125.324500 Burning house near the plaza',
        ])->assertCreated();

        $incident = EmergencyIncident::sole();

        $this->assertSame('fire', $incident->incidentType->slug);
        $this->assertEqualsWithDelta(6.822, (float) $incident->latitude, 0.00001);
        $this->assertEqualsWithDelta(125.3245, (float) $incident->longitude, 0.00001);
        $this->assertStringContainsString('Burning house', $incident->description);
    }

    public function test_an_sms_without_coordinates_is_rejected(): void
    {
        $this->send([
            'sender' => '+639171234567',
            'body' => 'RESKYO|fire|There is a fire near the market',
        ])->assertStatus(422);

        $this->assertSame(0, EmergencyIncident::count());
    }

    public function test_a_retried_gateway_message_does_not_create_a_duplicate(): void
    {
        $payload = [
            'id' => 'gw-2002',
            'sender' => '+639171234567',
            'body' => 'RESKYO|fire|6.822|125.3245|Fire near the market',
        ];

        $first = $this->send($payload)->assertCreated();
        $second = $this->send($payload)->assertOk()->assertJson(['created' => false]);

        $this->assertSame($first->json('incident.id'), $second->json('incident.id'));
        $this->assertSame(1, EmergencyIncident::count());
    }

    public function test_the_sender_is_matched_to_their_resident_account(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_RESIDENT]);
        Resident::create([
            'user_id' => $user->id,
            'phone' => '09171234567',
            'barangay_id' => Barangay::factory()->create()->id,
        ]);

        $this->send([
            'sender' => '+639171234567',
            'body' => 'RESKYO|medical-emergency|6.822|125.3245|Someone collapsed',
        ])->assertCreated();

        $this->assertSame($user->id, EmergencyIncident::sole()->reporter_id);
    }

    public function test_a_volunteer_number_is_also_matched(): void
    {
        $responder = VolunteerResponder::factory()->create(['phone' => '09171234567']);

        $this->send([
            'sender' => '+639171234567',
            'body' => 'RESKYO|fire|6.822|125.3245|Fire near the market',
        ])->assertCreated();

        $this->assertSame($responder->user_id, EmergencyIncident::sole()->reporter_id);
    }

    public function test_an_unknown_sender_is_stored_against_the_sms_reporter_account(): void
    {
        $this->send([
            'sender' => '+639999999999',
            'body' => 'RESKYO|other|6.822|125.3245|Need help',
        ])->assertCreated();

        $incident = EmergencyIncident::sole();
        $reporter = $incident->reporter;

        $this->assertSame('sms-reports@reskyo.local', $reporter->email);
        $this->assertSame('+639999999999', $reporter->resident->phone);
    }

    public function test_a_later_app_sync_reconciles_with_the_sms_report(): void
    {
        $clientReference = 'a1b2c3d4-0000-0000-0000-000000000123';

        $this->send([
            'sender' => '+639171234567',
            'body' => 'RESKYO|fire|6.822|125.3245|'.$clientReference.'|Fire near the market',
        ])->assertCreated();

        $incident = EmergencyIncident::sole();
        $this->assertSame($clientReference, $incident->client_reference);

        // The app comes back online and posts the queued report with the same
        // client reference: it must resolve to the SMS incident, not clone it.
        $user = User::factory()->create(['role' => User::ROLE_RESIDENT]);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->postJson('/api/incidents', [
            'client_reference' => $clientReference,
            'incident_type_id' => $incident->incident_type_id,
            'description' => 'Fire near the market',
            'latitude' => 6.822,
            'longitude' => 125.3245,
        ])->assertOk()->assertJson(['incident' => ['id' => $incident->id]]);

        $this->assertSame(1, EmergencyIncident::count());
    }

    public function test_the_barangay_is_resolved_from_the_coordinates(): void
    {
        $barangay = Barangay::factory()->create(['name' => 'Zone 1']);
        $barangay->update(['polygon' => [
            [125.16, 6.08],
            [125.19, 6.08],
            [125.19, 6.10],
            [125.16, 6.10],
            [125.16, 6.08],
        ]]);

        $this->send([
            'sender' => '+639171234567',
            'body' => 'RESKYO|fire|6.822|125.3245|Fire near the market',
        ])->assertCreated();

        $this->assertSame($barangay->id, EmergencyIncident::sole()->barangay_id);
    }
}
