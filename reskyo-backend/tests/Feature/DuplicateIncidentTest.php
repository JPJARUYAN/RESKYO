<?php

namespace Tests\Feature;

use App\Livewire\Incidents\Detail;
use App\Models\Dispatch;
use App\Models\EmergencyIncident;
use App\Models\IncidentType;
use App\Models\User;
use App\Services\DuplicateIncidentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Chapter II 2.5.1.9: reports that describe the same emergency should be
 * detectable, and the CDRRMO should be able to manage them as one incident.
 */
class DuplicateIncidentTest extends TestCase
{
    use RefreshDatabase;

    private const LAT = 6.822;

    private const LNG = 125.3245;

    private function cdrrmo(): User
    {
        return User::factory()->create(['role' => User::ROLE_CDRRMO]);
    }

    private function incident(
        IncidentType $type,
        float $lat = self::LAT,
        float $lng = self::LNG,
        ?string $reportedAt = null,
        array $attributes = [],
    ): EmergencyIncident {
        return EmergencyIncident::factory()->create(array_merge([
            'incident_type_id' => $type->id,
            'reporter_id' => User::factory()->create(['role' => User::ROLE_RESIDENT])->id,
            'latitude' => $lat,
            'longitude' => $lng,
            'reported_at' => $reportedAt ? \Illuminate\Support\Carbon::parse($reportedAt) : now(),
            'status' => EmergencyIncident::STATUS_PENDING_VERIFICATION,
        ], $attributes));
    }

    public function test_nearby_same_type_recent_reports_are_suggested(): void
    {
        $type = IncidentType::factory()->create();
        $otherType = IncidentType::factory()->create();

        $base = $this->incident($type);
        $nearby = $this->incident($type, self::LAT + 0.0003, self::LNG);
        $far = $this->incident($type, self::LAT + 0.02, self::LNG);
        $differentType = $this->incident($otherType);
        $old = $this->incident($type, self::LAT, self::LNG, now()->subHours(5)->toDateTimeString());
        $alreadyMerged = $this->incident($type, self::LAT, self::LNG, null, [
            'duplicate_of_id' => $far->id,
            'status' => EmergencyIncident::STATUS_DUPLICATE,
        ]);

        $found = app(DuplicateIncidentService::class)->findPossibleDuplicates($base);

        $this->assertSame([$nearby->id], $found->pluck('id')->all());
        $this->assertFalse($found->contains('id', $far->id));
        $this->assertFalse($found->contains('id', $differentType->id));
        $this->assertFalse($found->contains('id', $old->id));
        $this->assertFalse($found->contains('id', $alreadyMerged->id));
    }

    public function test_merging_links_both_reports_and_leaves_the_active_queue(): void
    {
        $type = IncidentType::factory()->create();
        $base = $this->incident($type);
        $duplicate = $this->incident($type, self::LAT + 0.0003, self::LNG);
        $operator = $this->cdrrmo();

        app(DuplicateIncidentService::class)->merge($duplicate, $base, $operator);

        $duplicate->refresh();
        $this->assertSame(EmergencyIncident::STATUS_DUPLICATE, $duplicate->status);
        $this->assertSame($base->id, $duplicate->duplicate_of_id);

        $this->assertDatabaseHas('incident_updates', [
            'incident_id' => $duplicate->id,
            'event_type' => 'duplicate_merged',
            'actor_user_id' => $operator->id,
        ]);
        $this->assertDatabaseHas('incident_updates', [
            'incident_id' => $base->id,
            'event_type' => 'duplicate_linked',
            'actor_user_id' => $operator->id,
        ]);

        // A merged duplicate must no longer appear as a suggestion.
        $found = app(DuplicateIncidentService::class)->findPossibleDuplicates($base);
        $this->assertFalse($found->contains('id', $duplicate->id));
    }

    public function test_a_report_with_active_dispatches_cannot_be_merged(): void
    {
        $type = IncidentType::factory()->create();
        $base = $this->incident($type);
        $duplicate = $this->incident($type, self::LAT + 0.0003, self::LNG);

        Dispatch::create([
            'incident_id' => $duplicate->id,
            'volunteer_responder_id' => \App\Models\VolunteerResponder::factory()->create()->id,
            'status' => Dispatch::STATUS_ASSIGNED,
            'assigned_at' => now(),
        ]);

        $this->expectException(\RuntimeException::class);

        app(DuplicateIncidentService::class)->merge($duplicate, $base, $this->cdrrmo());
    }

    public function test_dismissing_a_suggestion_hides_it_from_both_reports(): void
    {
        $type = IncidentType::factory()->create();
        $base = $this->incident($type);
        $other = $this->incident($type, self::LAT + 0.0003, self::LNG);

        $service = app(DuplicateIncidentService::class);
        $this->assertTrue($service->findPossibleDuplicates($base)->contains('id', $other->id));

        $service->dismiss($base, $other, $this->cdrrmo());

        $this->assertFalse($service->findPossibleDuplicates($base)->contains('id', $other->id));
        $this->assertFalse($service->findPossibleDuplicates($other)->contains('id', $base->id));
        $this->assertDatabaseHas('incident_duplicate_dismissals', [
            'incident_id' => $base->id,
            'duplicate_incident_id' => $other->id,
        ]);
    }

    public function test_detail_page_merges_a_possible_duplicate(): void
    {
        $type = IncidentType::factory()->create();
        $base = $this->incident($type);
        $duplicate = $this->incident($type, self::LAT + 0.0003, self::LNG);

        Livewire::actingAs($this->cdrrmo())
            ->test(Detail::class, ['incident' => $base])
            ->assertSee('Possible duplicate reports')
            ->assertSee('Report #'.$duplicate->id)
            ->call('mergeDuplicate', $duplicate->id)
            ->assertHasNoErrors()
            ->assertDontSee('Possible duplicate reports');

        $this->assertSame(EmergencyIncident::STATUS_DUPLICATE, $duplicate->fresh()->status);
        $this->assertSame($base->id, $duplicate->fresh()->duplicate_of_id);
    }

    public function test_detail_page_can_dismiss_a_suggestion(): void
    {
        $type = IncidentType::factory()->create();
        $base = $this->incident($type);
        $other = $this->incident($type, self::LAT + 0.0003, self::LNG);

        Livewire::actingAs($this->cdrrmo())
            ->test(Detail::class, ['incident' => $base])
            ->call('dismissDuplicate', $other->id)
            ->assertHasNoErrors()
            ->assertDontSee('Possible duplicate reports');

        $this->assertSame(EmergencyIncident::STATUS_PENDING_VERIFICATION, $other->fresh()->status);
        $this->assertDatabaseHas('incident_duplicate_dismissals', [
            'incident_id' => $base->id,
            'duplicate_incident_id' => $other->id,
        ]);
    }

    public function test_only_cdrrmo_can_merge_reports(): void
    {
        $type = IncidentType::factory()->create();
        $base = $this->incident($type);
        $duplicate = $this->incident($type, self::LAT + 0.0003, self::LNG);
        $resident = User::factory()->create(['role' => User::ROLE_RESIDENT]);

        Livewire::actingAs($resident)
            ->test(Detail::class, ['incident' => $base])
            ->call('mergeDuplicate', $duplicate->id)
            ->assertForbidden();

        $this->assertNull($duplicate->fresh()->duplicate_of_id);
    }

    public function test_duplicate_reports_are_excluded_from_the_active_dashboard_count(): void
    {
        $type = IncidentType::factory()->create();
        $base = $this->incident($type);
        $this->incident($type, self::LAT + 0.0003, self::LNG, null, [
            'status' => EmergencyIncident::STATUS_DUPLICATE,
            'duplicate_of_id' => $base->id,
        ]);

        Livewire::actingAs($this->cdrrmo())
            ->test(\App\Livewire\Dashboard::class)
            ->assertViewHas('activeIncidents', 1);
    }
}
