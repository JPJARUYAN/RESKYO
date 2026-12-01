<?php

namespace Tests\Feature;

use App\Models\Dispatch;
use App\Models\EmergencyIncident;
use App\Models\VolunteerResponder;
use App\Services\ResponderMatchingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResponderMatchingServiceTest extends TestCase
{
    use RefreshDatabase;

    private function incidentAt(float $lat, float $lng): EmergencyIncident
    {
        return EmergencyIncident::factory()->at($lat, $lng)->create();
    }

    public function test_only_available_responders_within_geofence_are_candidates(): void
    {
        // Digos City reference point.
        $lat = 6.822;
        $lng = 125.3245;

        $nearby = VolunteerResponder::factory()->at($lat + 0.005, $lng + 0.005)->create();
        VolunteerResponder::factory()->at($lat + 1.0, $lng + 1.0)->create();   // far away
        VolunteerResponder::factory()->at($lat + 0.005, $lng + 0.005)->unavailable()->create();

        $incident = $this->incidentAt($lat, $lng);
        $service = app(ResponderMatchingService::class);

        $this->assertTrue($service->findCandidates($incident)->contains('id', $nearby->id));
        $this->assertCount(1, $service->findCandidates($incident));
    }

    public function test_candidates_are_ranked_nearest_first(): void
    {
        $lat = 6.822;
        $lng = 125.3245;

        $far = VolunteerResponder::factory()->at($lat + 0.01, $lng + 0.01)->create();
        $close = VolunteerResponder::factory()->at($lat + 0.001, $lng + 0.001)->create();

        $incident = $this->incidentAt($lat, $lng);

        $ranked = app(ResponderMatchingService::class)->findCandidates($incident);

        $this->assertEquals($close->id, $ranked->first()->id);
        $this->assertEquals($far->id, $ranked->last()->id);
    }

    public function test_dispatch_nearest_creates_dispatch_rows(): void
    {
        $lat = 6.822;
        $lng = 125.3245;

        $responder = VolunteerResponder::factory()->at($lat + 0.001, $lng + 0.001)->create();
        $incident = $this->incidentAt($lat, $lng);

        $dispatches = app(ResponderMatchingService::class)->dispatchNearest($incident);

        $this->assertCount(1, $dispatches);
        $this->assertDatabaseHas('dispatches', [
            'incident_id' => $incident->id,
            'volunteer_responder_id' => $responder->id,
            'status' => Dispatch::STATUS_ASSIGNED,
        ]);
    }

    public function test_dispatch_nearest_is_idempotent_per_responder(): void
    {
        $lat = 6.822;
        $lng = 125.3245;

        VolunteerResponder::factory()->at($lat + 0.001, $lng + 0.001)->create();
        $incident = $this->incidentAt($lat, $lng);

        $service = app(ResponderMatchingService::class);
        $service->dispatchNearest($incident);
        $service->dispatchNearest($incident);

        $this->assertSame(1, Dispatch::where('incident_id', $incident->id)->count());
    }
}
