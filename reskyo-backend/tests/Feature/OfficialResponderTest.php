<?php

namespace Tests\Feature;

use App\Livewire\Responders\Index as RespondersIndex;
use App\Livewire\Users\Index as UsersIndex;
use App\Models\Dispatch;
use App\Models\EmergencyIncident;
use App\Models\User;
use App\Models\VolunteerResponder;
use App\Services\ResponderMatchingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Chapter II 2.5.1: the CDRRMO can also field its own responders. They share
 * the responder profile/pipeline with volunteers but receive directives they
 * cannot decline.
 */
class OfficialResponderTest extends TestCase
{
    use RefreshDatabase;

    private const LAT = 6.822;

    private const LNG = 125.3245;

    private function officialResponder(): array
    {
        $user = User::factory()->create(['role' => User::ROLE_CDRRMO_RESPONDER]);
        $responder = VolunteerResponder::factory()
            ->at(self::LAT + 0.001, self::LNG + 0.001)
            ->create([
                'user_id' => $user->id,
                'responder_kind' => VolunteerResponder::KIND_CDRRMO,
                'organization' => 'CDRRMO Digos',
            ]);

        return [$user, $responder];
    }

    private function incident(): EmergencyIncident
    {
        return EmergencyIncident::factory()->at(self::LAT, self::LNG)->create([
            'reporter_id' => User::factory()->create(['role' => User::ROLE_RESIDENT])->id,
        ]);
    }

    public function test_official_responders_are_matching_candidates(): void
    {
        [, $responder] = $this->officialResponder();
        $incident = $this->incident();

        $candidates = app(ResponderMatchingService::class)->findCandidates($incident);

        $this->assertTrue($candidates->contains('id', $responder->id));
    }

    public function test_official_assignment_is_auto_accepted_and_acknowledged(): void
    {
        [, $responder] = $this->officialResponder();
        $incident = $this->incident();

        $dispatches = app(ResponderMatchingService::class)
            ->dispatchSelected($incident, [$responder->id]);

        $this->assertCount(1, $dispatches);
        $dispatch = $dispatches->first();

        $this->assertSame(Dispatch::STATUS_ACCEPTED, $dispatch->status);
        $this->assertNotNull($dispatch->acknowledged_at);
        $this->assertNotNull($dispatch->assigned_at);
    }

    public function test_official_responder_cannot_decline_an_assignment(): void
    {
        [$user, $responder] = $this->officialResponder();
        $incident = $this->incident();

        $dispatch = Dispatch::create([
            'incident_id' => $incident->id,
            'volunteer_responder_id' => $responder->id,
            'status' => Dispatch::STATUS_ACCEPTED,
            'assigned_at' => now(),
            'acknowledged_at' => now(),
        ]);

        $this->withToken($user->createToken('test')->plainTextToken)
            ->patchJson("/api/dispatches/{$dispatch->id}", ['status' => Dispatch::STATUS_DECLINED])
            ->assertStatus(422)
            ->assertJsonPath(
                'message',
                'CDRRMO responders cannot decline an assignment. Contact dispatch if you are unavailable.'
            );

        $this->assertDatabaseHas('dispatches', [
            'id' => $dispatch->id,
            'status' => Dispatch::STATUS_ACCEPTED,
        ]);
    }

    public function test_official_responder_can_progress_and_complete(): void
    {
        [$user, $responder] = $this->officialResponder();
        $incident = $this->incident();

        $dispatch = Dispatch::create([
            'incident_id' => $incident->id,
            'volunteer_responder_id' => $responder->id,
            'status' => Dispatch::STATUS_ACCEPTED,
            'assigned_at' => now(),
            'acknowledged_at' => now(),
        ]);

        $token = $user->createToken('test')->plainTextToken;

        foreach ([
            Dispatch::STATUS_EN_ROUTE,
            Dispatch::STATUS_ARRIVED_ON_SCENE,
            Dispatch::STATUS_OPERATION_ONGOING,
            Dispatch::STATUS_INCIDENT_COMPLETED,
        ] as $status) {
            $this->withToken($token)
                ->patchJson("/api/dispatches/{$dispatch->id}", ['status' => $status])
                ->assertOk();
        }

        $this->assertDatabaseHas('emergency_incidents', [
            'id' => $incident->id,
            'status' => EmergencyIncident::STATUS_RESOLVED,
        ]);
    }

    public function test_official_responder_uses_the_responder_api_without_pending_approval(): void
    {
        [$user] = $this->officialResponder();

        $this->withToken($user->createToken('test')->plainTextToken)
            ->getJson('/api/dispatches')
            ->assertOk()
            ->assertJsonCount(0, 'dispatches');
    }

    public function test_admin_can_create_an_official_responder_account(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_CDRRMO]);
        $this->actingAs($admin);

        Livewire::test(UsersIndex::class)
            ->call('openCreate')
            ->set('name', 'Official Responder')
            ->set('email', 'official@reskyo.test')
            ->set('password', 'password')
            ->set('phone', '09170000009')
            ->set('roleForm', User::ROLE_CDRRMO_RESPONDER)
            ->call('save')
            ->assertHasNoErrors();

        $user = User::where('email', 'official@reskyo.test')->firstOrFail();

        $this->assertTrue($user->isOfficialResponder());
        $this->assertDatabaseHas('volunteer_responders', [
            'user_id' => $user->id,
            'responder_kind' => VolunteerResponder::KIND_CDRRMO,
            'phone' => '09170000009',
            'is_approved' => true,
        ]);
    }

    public function test_responder_admin_can_create_an_official_responder_profile(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_CDRRMO]);
        $this->actingAs($admin);

        Livewire::test(RespondersIndex::class)
            ->call('openCreate')
            ->set('name', 'Field Officer')
            ->set('email', 'field@reskyo.test')
            ->set('password', 'password')
            ->set('phone', '09170000010')
            ->set('responderKind', VolunteerResponder::KIND_CDRRMO)
            ->set('availabilityStatus', VolunteerResponder::AVAILABILITY_AVAILABLE)
            ->call('save')
            ->assertHasNoErrors();

        $user = User::where('email', 'field@reskyo.test')->firstOrFail();

        $this->assertSame(User::ROLE_CDRRMO_RESPONDER, $user->role);
        $this->assertDatabaseHas('volunteer_responders', [
            'user_id' => $user->id,
            'responder_kind' => VolunteerResponder::KIND_CDRRMO,
            'is_approved' => true,
        ]);
    }
}
