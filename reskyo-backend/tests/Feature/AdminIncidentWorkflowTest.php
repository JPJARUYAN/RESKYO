<?php

namespace Tests\Feature;

use App\Events\IncidentDispatched;
use App\Livewire\Incidents\Detail;
use App\Models\Barangay;
use App\Models\EmergencyIncident;
use App\Models\IncidentType;
use App\Models\PartnerAgency;
use App\Models\User;
use App\Models\VolunteerResponder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Tests\TestCase;

class AdminIncidentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function cdrrmo(): User
    {
        return User::factory()->create(['role' => User::ROLE_CDRRMO]);
    }

    private function pendingIncident(EmergencyIncident $incident): void
    {
        $incident->forceFill(['status' => EmergencyIncident::STATUS_PENDING_VERIFICATION])->save();
    }

    public function test_verify_marks_report_verified_without_dispatching_anyone(): void
    {
        Event::fake([IncidentDispatched::class]);

        $lat = 6.822;
        $lng = 125.3245;
        VolunteerResponder::factory()->at($lat + 0.001, $lng + 0.001)->create();
        $reporter = User::factory()->create(['role' => User::ROLE_RESIDENT]);
        $incident = EmergencyIncident::factory()->at($lat, $lng)->create(['reporter_id' => $reporter->id]);
        $this->pendingIncident($incident);

        Livewire::actingAs($this->cdrrmo())
            ->test(Detail::class, ['incident' => $incident])
            ->call('verify')
            ->assertHasNoErrors()
            ->assertSee('Nearest available responders');

        // Chapter II 2.5.1.6/2.5.1.8: verification is a review step. It must
        // not notify anybody until the operator explicitly picks responders.
        $this->assertDatabaseHas('emergency_incidents', [
            'id' => $incident->id,
            'status' => EmergencyIncident::STATUS_VERIFIED,
        ]);
        $this->assertDatabaseCount('dispatches', 0);
        $this->assertDatabaseHas('incident_updates', [
            'incident_id' => $incident->id,
            'event_type' => 'incident_verified',
        ]);

        Event::assertNotDispatched(IncidentDispatched::class);
    }

    public function test_verify_is_forbidden_for_non_cdrrmo(): void
    {
        $reporter = User::factory()->create(['role' => User::ROLE_RESIDENT]);
        $incident = EmergencyIncident::factory()->at(6.822, 125.3245)->create(['reporter_id' => $reporter->id]);
        $this->pendingIncident($incident);

        Livewire::actingAs($reporter)
            ->test(Detail::class, ['incident' => $incident])
            ->call('verify')
            ->assertForbidden();
    }

    public function test_request_support_records_agency_notification(): void
    {
        $reporter = User::factory()->create(['role' => User::ROLE_RESIDENT]);
        $incident = EmergencyIncident::factory()->at(6.822, 125.3245)->create(['reporter_id' => $reporter->id]);
        $agency = PartnerAgency::create(['name' => 'BFP Digos', 'type' => 'bfp']);

        Livewire::actingAs($this->cdrrmo())
            ->test(Detail::class, ['incident' => $incident])
            ->set('agencyId', $agency->id)
            ->set('supportType', 'fire suppression')
            ->call('requestSupport')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('incident_agency_supports', [
            'incident_id' => $incident->id,
            'partner_agency_id' => $agency->id,
            'support_type' => 'fire suppression',
        ]);
        $this->assertDatabaseHas('incident_updates', [
            'incident_id' => $incident->id,
            'event_type' => 'agency_support_requested',
        ]);
    }

    public function test_request_support_requires_valid_agency(): void
    {
        $reporter = User::factory()->create(['role' => User::ROLE_RESIDENT]);
        $incident = EmergencyIncident::factory()->at(6.822, 125.3245)->create(['reporter_id' => $reporter->id]);

        Livewire::actingAs($this->cdrrmo())
            ->test(Detail::class, ['incident' => $incident])
            ->set('agencyId', 9999)
            ->call('requestSupport')
            ->assertHasErrors('agencyId');
    }

    public function test_dispatch_board_manual_dispatch_and_resolve(): void
    {
        $lat = 6.822;
        $lng = 125.3245;

        $reporter = User::factory()->create(['role' => User::ROLE_RESIDENT]);
        $incident = EmergencyIncident::factory()->at($lat, $lng)->create([
            'reporter_id' => $reporter->id,
            'status' => EmergencyIncident::STATUS_ONGOING,
        ]);
        $responder = VolunteerResponder::factory()->at($lat, $lng)->create();

        Livewire::actingAs($this->cdrrmo())
            ->test(\App\Livewire\DispatchBoard\Index::class)
            ->call('openManualDispatch', $incident->id)
            ->set('responderId', $responder->id)
            ->call('dispatchResponder')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('dispatches', [
            'incident_id' => $incident->id,
            'volunteer_responder_id' => $responder->id,
        ]);

        $dispatch = $incident->dispatches()->firstOrFail();

        Livewire::actingAs($this->cdrrmo())
            ->test(\App\Livewire\DispatchBoard\Index::class)
            ->call('updateStatus', $dispatch->id, 'incident_completed')
            ->call('resolve', $incident->id)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('emergency_incidents', [
            'id' => $incident->id,
            'status' => EmergencyIncident::STATUS_RESOLVED,
        ]);
    }
}
