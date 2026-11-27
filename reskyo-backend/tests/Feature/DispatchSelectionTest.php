<?php

namespace Tests\Feature;

use App\Events\IncidentDispatched;
use App\Livewire\DispatchBoard\Index as DispatchBoard;
use App\Livewire\Incidents\Detail;
use App\Models\Dispatch;
use App\Models\EmergencyIncident;
use App\Models\User;
use App\Models\VolunteerResponder;
use App\Services\ResponderMatchingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Chapter II 2.5.1.8: the system ranks nearby available responders and the
 * CDRRMO operator chooses who to dispatch. Nobody is notified automatically
 * on verification, only the responders the operator picks (or "dispatch all").
 */
class DispatchSelectionTest extends TestCase
{
    use RefreshDatabase;

    private const LAT = 6.822;

    private const LNG = 125.3245;

    private function cdrrmo(): User
    {
        return User::factory()->create(['role' => User::ROLE_CDRRMO]);
    }

    private function incident(string $status = EmergencyIncident::STATUS_VERIFIED): EmergencyIncident
    {
        return EmergencyIncident::factory()->at(self::LAT, self::LNG)->create([
            'reporter_id' => User::factory()->create(['role' => User::ROLE_RESIDENT])->id,
            'status' => $status,
        ]);
    }

    private function responderAtOffset(float $degrees): VolunteerResponder
    {
        return VolunteerResponder::factory()
            ->at(self::LAT + $degrees, self::LNG)
            ->create();
    }

    public function test_candidates_are_ranked_nearest_first(): void
    {
        $incident = $this->incident();

        $far = $this->responderAtOffset(0.02);
        $near = $this->responderAtOffset(0.002);
        $mid = $this->responderAtOffset(0.01);

        $ranked = app(ResponderMatchingService::class)->findCandidates($incident);

        $this->assertSame(
            [$near->id, $mid->id, $far->id],
            $ranked->pluck('id')->all()
        );

        // The view needs the distance for display/sorting.
        $this->assertGreaterThan($ranked[0]->distance_km, $ranked[1]->distance_km);
    }

    public function test_candidates_outside_the_radius_are_excluded(): void
    {
        $incident = $this->incident();

        $inside = $this->responderAtOffset(0.01);
        $outside = $this->responderAtOffset(0.05); // ~5.5 km away

        $ranked = app(ResponderMatchingService::class)->findCandidates($incident);

        $this->assertTrue($ranked->contains('id', $inside->id));
        $this->assertFalse($ranked->contains('id', $outside->id));
    }

    public function test_unavailable_unapproved_or_inactive_responders_are_never_candidates(): void
    {
        $incident = $this->incident();

        $available = $this->responderAtOffset(0.005);
        VolunteerResponder::factory()->at(self::LAT + 0.005, self::LNG)->unavailable()->create();
        VolunteerResponder::factory()->at(self::LAT + 0.005, self::LNG)->pending()->create();

        $inactive = VolunteerResponder::factory()->at(self::LAT + 0.005, self::LNG)->create();
        $inactive->user->forceFill(['is_active' => false])->save();

        $ranked = app(ResponderMatchingService::class)->findCandidates($incident);

        $this->assertSame([$available->id], $ranked->pluck('id')->all());
    }

    public function test_only_the_selected_responders_are_dispatched(): void
    {
        $incident = $this->incident();

        $first = $this->responderAtOffset(0.005);
        $second = $this->responderAtOffset(0.006);
        $third = $this->responderAtOffset(0.007);

        $created = app(ResponderMatchingService::class)
            ->dispatchSelected($incident, [$first->id, $third->id]);

        $this->assertCount(2, $created);
        $this->assertEqualsCanonicalizing(
            [$first->id, $third->id],
            $incident->dispatches()->pluck('volunteer_responder_id')->all()
        );
        $this->assertDatabaseMissing('dispatches', [
            'incident_id' => $incident->id,
            'volunteer_responder_id' => $second->id,
        ]);
    }

    public function test_dispatch_selected_ignores_unknown_and_out_of_range_ids(): void
    {
        $incident = $this->incident();

        $nearby = $this->responderAtOffset(0.005);
        $farAway = $this->responderAtOffset(0.05);

        $created = app(ResponderMatchingService::class)
            ->dispatchSelected($incident, [$nearby->id, $farAway->id, 999999]);

        $this->assertCount(1, $created);
        $this->assertSame($nearby->id, $created->first()->volunteer_responder_id);
    }

    public function test_dispatch_all_nearby_assigns_every_candidate_once(): void
    {
        $incident = $this->incident();

        $this->responderAtOffset(0.003);
        $this->responderAtOffset(0.006);
        $this->responderAtOffset(0.009);
        $this->responderAtOffset(0.05); // outside radius, never dispatched

        $service = app(ResponderMatchingService::class);

        $this->assertCount(3, $service->dispatchNearest($incident));

        // Running it again must not create duplicate assignments.
        $this->assertCount(0, $service->dispatchNearest($incident));
        $this->assertSame(3, Dispatch::where('incident_id', $incident->id)->count());
    }

    public function test_detail_page_dispatches_only_the_ticked_responders(): void
    {
        Event::fake([IncidentDispatched::class]);

        $incident = $this->incident(EmergencyIncident::STATUS_VERIFIED);
        $chosen = $this->responderAtOffset(0.004);
        $ignored = $this->responderAtOffset(0.006);

        Livewire::actingAs($this->cdrrmo())
            ->test(Detail::class, ['incident' => $incident])
            ->set('selectedResponderIds', [$chosen->id])
            ->call('dispatchSelected')
            ->assertHasNoErrors()
            ->assertSee('Dispatched');

        $this->assertDatabaseHas('emergency_incidents', [
            'id' => $incident->id,
            'status' => EmergencyIncident::STATUS_DISPATCHED,
        ]);
        $this->assertDatabaseHas('dispatches', [
            'incident_id' => $incident->id,
            'volunteer_responder_id' => $chosen->id,
        ]);
        $this->assertDatabaseMissing('dispatches', [
            'incident_id' => $incident->id,
            'volunteer_responder_id' => $ignored->id,
        ]);

        Event::assertDispatched(IncidentDispatched::class);
    }

    public function test_dispatch_selected_requires_a_selection(): void
    {
        $incident = $this->incident(EmergencyIncident::STATUS_VERIFIED);
        $this->responderAtOffset(0.004);

        Livewire::actingAs($this->cdrrmo())
            ->test(Detail::class, ['incident' => $incident])
            ->call('dispatchSelected')
            ->assertHasErrors('selectedResponderIds');

        $this->assertDatabaseCount('dispatches', 0);
        $this->assertSame(EmergencyIncident::STATUS_VERIFIED, $incident->fresh()->status);
    }

    public function test_dispatch_selected_is_forbidden_for_non_cdrrmo(): void
    {
        $incident = $this->incident(EmergencyIncident::STATUS_VERIFIED);
        $responder = $this->responderAtOffset(0.004);
        $resident = User::factory()->create(['role' => User::ROLE_RESIDENT]);

        Livewire::actingAs($resident)
            ->test(Detail::class, ['incident' => $incident])
            ->set('selectedResponderIds', [$responder->id])
            ->call('dispatchSelected')
            ->assertForbidden();

        $this->assertDatabaseCount('dispatches', 0);
    }

    public function test_dispatch_board_rejects_a_responder_outside_the_ranked_list(): void
    {
        $incident = $this->incident(EmergencyIncident::STATUS_ONGOING);
        $nearby = $this->responderAtOffset(0.005);
        $farAway = $this->responderAtOffset(0.05);

        Livewire::actingAs($this->cdrrmo())
            ->test(DispatchBoard::class)
            ->call('openManualDispatch', $incident->id)
            ->set('responderId', $farAway->id)
            ->call('dispatchResponder')
            ->assertHasErrors('responderId');

        $this->assertDatabaseCount('dispatches', 0);

        Livewire::actingAs($this->cdrrmo())
            ->test(DispatchBoard::class)
            ->call('openManualDispatch', $incident->id)
            ->set('responderId', $nearby->id)
            ->call('dispatchResponder')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('dispatches', [
            'incident_id' => $incident->id,
            'volunteer_responder_id' => $nearby->id,
        ]);
    }

    public function test_dispatch_board_moves_a_verified_incident_to_dispatched(): void
    {
        Event::fake([IncidentDispatched::class]);

        $incident = $this->incident(EmergencyIncident::STATUS_VERIFIED);
        $responder = $this->responderAtOffset(0.005);

        Livewire::actingAs($this->cdrrmo())
            ->test(DispatchBoard::class)
            ->assertSee('Incident #'.$incident->id)
            ->call('openManualDispatch', $incident->id)
            ->assertSee('Nearest available responders')
            ->set('responderId', $responder->id)
            ->call('dispatchResponder')
            ->assertHasNoErrors();

        $this->assertSame(
            EmergencyIncident::STATUS_DISPATCHED,
            $incident->fresh()->status
        );

        Event::assertDispatched(IncidentDispatched::class);
    }
}
