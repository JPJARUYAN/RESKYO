<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\Incidents\Detail;
use App\Models\EmergencyIncident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Chapter II 2.5.1.2: new reports must stay visibly/audibly flagged on the
 * dashboard until a CDRRMO operator acknowledges (reviews) them.
 */
class DashboardAlertTest extends TestCase
{
    use RefreshDatabase;

    private function cdrrmo(): User
    {
        return User::factory()->create(['role' => User::ROLE_CDRRMO]);
    }

    private function pendingIncident(): EmergencyIncident
    {
        return EmergencyIncident::factory()->create([
            'status' => EmergencyIncident::STATUS_PENDING_VERIFICATION,
        ]);
    }

    public function test_dashboard_banner_lists_unacknowledged_pending_reports(): void
    {
        $first = $this->pendingIncident();
        $second = $this->pendingIncident();

        Livewire::actingAs($this->cdrrmo())
            ->test(Dashboard::class)
            ->assertViewHas('pendingAlertCount', 2)
            ->assertViewHas('latestAlertId', $second->id)
            ->assertSee('2 new reports awaiting review')
            ->assertSee('#'.$first->id)
            ->assertSee('#'.$second->id);
    }

    public function test_acknowledged_reports_leave_the_alert_queue_but_stay_active(): void
    {
        $incident = $this->pendingIncident();

        Livewire::actingAs($this->cdrrmo())
            ->test(Dashboard::class)
            ->call('acknowledge', $incident->id)
            ->assertHasNoErrors()
            ->assertViewHas('pendingAlertCount', 0)
            ->assertDontSee('awaiting review');

        $incident->refresh();
        $this->assertNotNull($incident->acknowledged_at);
        $this->assertNotNull($incident->acknowledged_by);

        // Reviewing is not the same as resolving: the report still counts as
        // an active incident on the dashboard.
        Livewire::actingAs($this->cdrrmo())
            ->test(Dashboard::class)
            ->assertViewHas('activeIncidents', 1);
    }

    public function test_acknowledgement_records_an_audit_trail_entry(): void
    {
        $incident = $this->pendingIncident();
        $operator = $this->cdrrmo();

        Livewire::actingAs($operator)
            ->test(Dashboard::class)
            ->call('acknowledge', $incident->id);

        $this->assertDatabaseHas('incident_updates', [
            'incident_id' => $incident->id,
            'actor_user_id' => $operator->id,
            'event_type' => 'incident_acknowledged',
        ]);
    }

    public function test_acknowledging_twice_keeps_the_first_reviewer(): void
    {
        $incident = $this->pendingIncident();
        $firstOperator = $this->cdrrmo();

        Livewire::actingAs($firstOperator)
            ->test(Dashboard::class)
            ->call('acknowledge', $incident->id);

        $secondOperator = $this->cdrrmo();
        Livewire::actingAs($secondOperator)
            ->test(Dashboard::class)
            ->call('acknowledge', $incident->id);

        $this->assertSame($firstOperator->id, $incident->fresh()->acknowledged_by);
        $this->assertDatabaseCount('incident_updates', 1);
    }

    public function test_acknowledge_all_clears_every_pending_report_but_not_resolved_ones(): void
    {
        $pending = $this->pendingIncident();
        $alsoPending = $this->pendingIncident();
        $resolved = EmergencyIncident::factory()->create([
            'status' => EmergencyIncident::STATUS_RESOLVED,
        ]);

        Livewire::actingAs($this->cdrrmo())
            ->test(Dashboard::class)
            ->call('acknowledgeAll')
            ->assertHasNoErrors()
            ->assertViewHas('pendingAlertCount', 0);

        $this->assertNotNull($pending->fresh()->acknowledged_at);
        $this->assertNotNull($alsoPending->fresh()->acknowledged_at);
        $this->assertNull($resolved->fresh()->acknowledged_at);
    }

    public function test_only_cdrrmo_personnel_can_acknowledge(): void
    {
        $incident = $this->pendingIncident();
        $resident = User::factory()->create(['role' => User::ROLE_RESIDENT]);

        Livewire::actingAs($resident)
            ->test(Dashboard::class)
            ->call('acknowledge', $incident->id)
            ->assertForbidden();

        $this->assertNull($incident->fresh()->acknowledged_at);
    }

    public function test_incident_detail_page_can_acknowledge_a_report(): void
    {
        $incident = $this->pendingIncident();
        $operator = $this->cdrrmo();

        Livewire::actingAs($operator)
            ->test(Detail::class, ['incident' => $incident])
            ->assertSee('Acknowledge')
            ->call('acknowledge')
            ->assertHasNoErrors()
            ->assertSee('Acknowledged');

        $this->assertNotNull($incident->fresh()->acknowledged_at);
        $this->assertSame($operator->id, $incident->fresh()->acknowledged_by);
    }
}
