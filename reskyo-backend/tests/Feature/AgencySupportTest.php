<?php

namespace Tests\Feature;

use App\Livewire\Incidents\Detail;
use App\Models\EmergencyIncident;
use App\Models\IncidentType;
use App\Models\Notification as ReskyoNotification;
use App\Models\PartnerAgency;
use App\Models\User;
use App\Services\AgencySupportService;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Chapter II 2.10.2: the CDRRMO can request support from a partner agency
 * without naming an individual responder. The request carries the incident
 * location (geotag) and is delivered by SMS.
 */
class AgencySupportTest extends TestCase
{
    use RefreshDatabase;

    private function cdrrmo(): User
    {
        return User::factory()->create(['role' => User::ROLE_CDRRMO]);
    }

    private function incident(string $slug = 'fire'): EmergencyIncident
    {
        $type = IncidentType::factory()->create([
            'slug' => $slug,
            'name' => ucfirst(str_replace('-', ' ', $slug)),
        ]);

        return EmergencyIncident::factory()->at(6.822, 125.3245)->create([
            'incident_type_id' => $type->id,
            'reporter_id' => User::factory()->create(['role' => User::ROLE_RESIDENT])->id,
            'description' => 'Fire spreading toward the residential block.',
        ]);
    }

    private function agency(string $type = PartnerAgency::TYPE_BFP, ?string $phone = '09171234567'): PartnerAgency
    {
        return PartnerAgency::create([
            'name' => strtoupper($type).' Digos',
            'type' => $type,
            'contact_name' => 'Duty Officer',
            'contact_phone' => $phone,
        ]);
    }

    private function fakeNotifications(): FakeNotificationService
    {
        $fake = new FakeNotificationService();
        $this->app->instance(NotificationService::class, $fake);

        return $fake;
    }

    public function test_support_request_is_sent_by_sms_with_the_geotagged_location(): void
    {
        $fake = $this->fakeNotifications();
        $incident = $this->incident('fire');
        $agency = $this->agency(PartnerAgency::TYPE_BFP);

        Livewire::actingAs($this->cdrrmo())
            ->test(Detail::class, ['incident' => $incident])
            ->set('agencyId', $agency->id)
            ->set('supportType', 'Fire suppression')
            ->call('requestSupport')
            ->assertHasNoErrors()
            ->assertSee('External support');

        $this->assertCount(1, $fake->sent);
        $this->assertSame($agency->contact_phone, $fake->sent[0]['phone']);
        $this->assertStringContainsString('BFP Digos', $fake->sent[0]['message']);
        $this->assertStringContainsString('Fire Suppression', $fake->sent[0]['message']);
        $this->assertStringContainsString('6.82200, 125.32450', $fake->sent[0]['message']);
        $this->assertStringContainsString('https://www.google.com/maps?q=6.822000,125.324500', $fake->sent[0]['message']);

        $support = $incident->agencySupports()->firstOrFail();
        $this->assertSame('sent', $support->delivery_status);
        $this->assertNotNull($support->notified_at);
        $this->assertNotNull($support->notification_id);
        $this->assertSame('agency_support', $support->notification->metadata['type']);
    }

    public function test_an_agency_without_a_phone_is_recorded_as_failed(): void
    {
        $fake = $this->fakeNotifications();
        $incident = $this->incident('fire');
        $agency = $this->agency(PartnerAgency::TYPE_BFP, null);

        Livewire::actingAs($this->cdrrmo())
            ->test(Detail::class, ['incident' => $incident])
            ->set('agencyId', $agency->id)
            ->call('requestSupport')
            ->assertHasNoErrors();

        $support = $incident->agencySupports()->firstOrFail();
        $this->assertSame('failed', $support->delivery_status);
        $this->assertStringContainsString('No contact phone', $support->delivery_error);
        $this->assertNull($support->notified_at);
        $this->assertCount(0, $fake->sent);
    }

    public function test_sms_provider_failure_is_visible_on_the_support_row(): void
    {
        // No fake: the real gateway has no Twilio credentials in the test env.
        $incident = $this->incident('fire');
        $agency = $this->agency();

        app(AgencySupportService::class)->request($incident, $agency, 'Fire suppression', $this->cdrrmo());

        $support = $incident->agencySupports()->firstOrFail();
        $this->assertSame('failed', $support->delivery_status);
        $this->assertStringContainsString('No SMS provider configured', $support->delivery_error);
        $this->assertNull($support->notified_at);
        $this->assertDatabaseHas('notifications', [
            'channel' => ReskyoNotification::CHANNEL_SMS,
            'status' => 'failed',
        ]);
    }

    public function test_agencies_are_recommended_by_incident_type(): void
    {
        $service = app(AgencySupportService::class);

        $this->assertSame(
            [PartnerAgency::TYPE_BFP, PartnerAgency::TYPE_BDRRMC],
            $service->suggestedAgencyTypes($this->incident('fire'))
        );
        $this->assertSame(
            [PartnerAgency::TYPE_PNP, PartnerAgency::TYPE_RED_CROSS],
            $service->suggestedAgencyTypes($this->incident('vehicular-accident'))
        );
        $this->assertSame(
            [PartnerAgency::TYPE_RED_CROSS, PartnerAgency::TYPE_BDRRMC],
            $service->suggestedAgencyTypes($this->incident('medical-emergency'))
        );
    }

    public function test_the_detail_page_groups_recommended_agencies_first(): void
    {
        $incident = $this->incident('fire');
        $bfp = $this->agency(PartnerAgency::TYPE_BFP);
        $private = $this->agency(PartnerAgency::TYPE_PRIVATE);

        Livewire::actingAs($this->cdrrmo())
            ->test(Detail::class, ['incident' => $incident])
            ->assertSee('Recommended for this incident')
            ->assertSee('Other agencies')
            ->assertSee($bfp->name)
            ->assertSee($private->name)
            ->assertViewHas('suggestedAgencies', fn ($agencies) => $agencies->pluck('id')->all() === [$bfp->id]);
    }

    public function test_requesting_support_is_forbidden_for_non_cdrrmo(): void
    {
        $incident = $this->incident('fire');
        $agency = $this->agency();
        $resident = User::factory()->create(['role' => User::ROLE_RESIDENT]);

        Livewire::actingAs($resident)
            ->test(Detail::class, ['incident' => $incident])
            ->set('agencyId', $agency->id)
            ->call('requestSupport')
            ->assertForbidden();

        $this->assertDatabaseCount('incident_agency_supports', 0);
    }
}

/**
 * Captures outbound SMS without hitting Twilio.
 */
class FakeNotificationService extends NotificationService
{
    /** @var array<int, array{phone: string, message: string, metadata: array}> */
    public array $sent = [];

    public function sendSms(string $phone, string $message, array $metadata = []): ReskyoNotification
    {
        $this->sent[] = compact('phone', 'message', 'metadata');

        return ReskyoNotification::create([
            'user_id' => null,
            'channel' => ReskyoNotification::CHANNEL_SMS,
            'title' => 'SMS',
            'body' => $message,
            'status' => 'sent',
            'metadata' => $metadata,
            'sent_at' => now(),
        ]);
    }
}
