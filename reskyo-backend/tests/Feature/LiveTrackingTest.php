<?php

namespace Tests\Feature;

use App\Livewire\Monitoring\Index as MonitoringIndex;
use App\Models\ResponderLocation;
use App\Models\User;
use App\Models\VolunteerResponder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Chapter II 2.5.1.11 / 2.5.2.8: responder movement is streamed to the backend
 * and the live map draws the recent trail.
 */
class LiveTrackingTest extends TestCase
{
    use RefreshDatabase;

    private const LAT = 6.822;

    private const LNG = 125.3245;

    public function test_location_ping_updates_live_position_and_history(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_VOLUNTEER_RESPONDER]);
        $responder = VolunteerResponder::factory()->create([
            'user_id' => $user->id,
            'current_latitude' => null,
            'current_longitude' => null,
        ]);

        $this->withToken($user->createToken('test')->plainTextToken)
            ->patchJson('/api/responders/me/location', [
                'latitude' => self::LAT,
                'longitude' => self::LNG,
            ])
            ->assertOk();

        $responder->refresh();
        $this->assertSame(self::LAT, $responder->current_latitude);
        $this->assertSame(self::LNG, $responder->current_longitude);

        $this->assertDatabaseHas('responder_locations', [
            'volunteer_responder_id' => $responder->id,
            'latitude' => self::LAT,
            'longitude' => self::LNG,
        ]);
    }

    public function test_geojson_includes_recent_movement_trail(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_CDRRMO]);
        $responder = VolunteerResponder::factory()->at(self::LAT, self::LNG)->create();

        foreach ([0, 1, 2] as $step) {
            ResponderLocation::create([
                'volunteer_responder_id' => $responder->id,
                'latitude' => self::LAT + ($step * 0.001),
                'longitude' => self::LNG + ($step * 0.001),
                'captured_at' => now()->subMinutes(3 - $step),
            ]);
        }

        $features = $this->actingAs($admin)
            ->getJson(route('map.responder-geojson'))
            ->assertOk()
            ->json('features');

        $feature = collect($features)->firstWhere('properties.group_type', 'responder');

        $this->assertNotNull($feature);
        $this->assertCount(3, $feature['properties']['trail']);
        $this->assertSame(
            [(float) self::LNG, (float) self::LAT],
            $feature['properties']['trail'][0]
        );
    }

    public function test_monitoring_page_shows_last_gps_ping(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_CDRRMO]);
        $responder = VolunteerResponder::factory()->at(self::LAT, self::LNG)->create();
        ResponderLocation::create([
            'volunteer_responder_id' => $responder->id,
            'latitude' => self::LAT,
            'longitude' => self::LNG,
            'captured_at' => now(),
        ]);

        $this->actingAs($admin);

        Livewire::test(MonitoringIndex::class)
            ->assertSee('GPS ping')
            ->assertSee($responder->user->name);
    }
}
