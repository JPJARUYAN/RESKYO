<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Chapter II 2.5.1.10 / 2.5.1.16: SMS delivery through Twilio when available,
 * otherwise through the sms-gate.app Android gateway, with every attempt
 * recorded for the notification log.
 */
class SmsGatewayTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_sms_is_delivered_through_the_android_gateway(): void
    {
        $this->useGateway();

        Http::fake([
            'api.sms-gate.app/*' => Http::response([
                'id' => 'gw-message-1',
                'state' => 'Pending',
            ], 202),
        ]);

        $notification = app(NotificationService::class)->sendSms(
            '09171234567',
            'RESKYO test message',
            ['type' => 'dispatch']
        );

        $this->assertSame('sent', $notification->status);
        $this->assertNotNull($notification->sent_at);
        $this->assertSame('sms_gateway', $notification->metadata['provider']);
        $this->assertSame('gw-message-1', $notification->metadata['provider_message_id']);
        $this->assertSame('Pending', $notification->metadata['provider_state']);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.sms-gate.app/3rdparty/v1/messages'
                && $request->method() === 'POST'
                && $request['message'] === 'RESKYO test message'
                && $request['phoneNumbers'] === ['+639171234567']
                && $request->hasHeader('Authorization', 'Basic '.base64_encode('gateway-user:gateway-pass'));
        });
    }

    public function test_gateway_failure_is_recorded_on_the_notification(): void
    {
        $this->useGateway();

        Http::fake([
            'api.sms-gate.app/*' => Http::response('SIM has no load', 503),
        ]);

        $notification = app(NotificationService::class)->sendSms('09171234567', 'RESKYO test message');

        $this->assertSame('failed', $notification->status);
        $this->assertSame('sms_gateway', $notification->metadata['provider']);
        $this->assertStringContainsString('HTTP 503', $notification->metadata['failure_reason']);
        $this->assertStringContainsString('SIM has no load', $notification->metadata['failure_reason']);
        $this->assertNull($notification->sent_at);
    }

    public function test_a_missing_provider_fails_with_an_actionable_message(): void
    {
        config([
            'services.twilio.sid' => null,
            'services.twilio.token' => null,
            'services.twilio.from' => null,
            'services.sms_gateway.enabled' => false,
            'services.sms_gateway.username' => null,
            'services.sms_gateway.password' => null,
        ]);

        $notification = app(NotificationService::class)->sendSms('09171234567', 'RESKYO test message');

        $this->assertSame('failed', $notification->status);
        $this->assertStringContainsString('No SMS provider configured', $notification->metadata['failure_reason']);
        Http::assertNothingSent();
    }

    public function test_twilio_takes_precedence_when_fully_configured(): void
    {
        $this->useGateway();
        config([
            'services.twilio.sid' => 'AC123',
            'services.twilio.token' => 'token',
            'services.twilio.from' => '+15550000000',
        ]);

        $this->assertSame(NotificationService::SMS_PROVIDER_TWILIO, app(NotificationService::class)->smsProvider());
    }

    public function test_philippine_numbers_are_normalized_to_e164(): void
    {
        $service = app(NotificationService::class);

        $this->assertSame('+639171234567', $service->normalizePhone('09171234567'));
        $this->assertSame('+639171234567', $service->normalizePhone('+63 917 123 4567'));
        $this->assertSame('+639171234567', $service->normalizePhone('639171234567'));
        $this->assertSame('+639171234567', $service->normalizePhone('9171234567'));
    }

    public function test_inbound_sms_is_recorded_as_received(): void
    {
        $notification = app(NotificationService::class)->recordInboundSms(
            '+639171234567',
            'RESKYO|fire|6.822|125.3245|Fire near the market',
            ['incident_id' => 7]
        );

        $this->assertSame(Notification::CHANNEL_SMS, $notification->channel);
        $this->assertSame('received', $notification->status);
        $this->assertSame('inbound', $notification->metadata['direction']);
        $this->assertSame('+639171234567', $notification->metadata['phone']);
        $this->assertSame(7, $notification->metadata['incident_id']);
    }
}
