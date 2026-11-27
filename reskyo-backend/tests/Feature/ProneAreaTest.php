<?php

namespace Tests\Feature;

use App\Models\EmergencyIncident;
use App\Models\IncidentType;
use App\Models\ProneArea;
use App\Models\User;
use App\Services\ProneAreaService;
use App\Http\Controllers\ProneGeoJsonController;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProneAreaTest extends TestCase
{
    use RefreshDatabase;

    private function loginAsCdrrmo(): static
    {
        $user = User::factory()->create(['role' => User::ROLE_CDRRMO]);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect();

        return $this;
    }

    private function squareZone(IncidentType $type): ProneArea
    {
        return ProneArea::create([
            'name' => 'Test Square Zone',
            'incident_type_id' => $type->id,
            'description' => 'Square test zone from 0,0 to 10,10 (lng,lat).',
            'polygon' => [
                [0, 0],
                [10, 0],
                [10, 10],
                [0, 10],
            ],
        ]);
    }

    public function test_point_in_polygon_contains_and_rejects(): void
    {
        $type = IncidentType::factory()->create();
        $zone = $this->squareZone($type);

        $this->assertTrue($zone->contains(5.0, 5.0));
        $this->assertTrue($zone->contains(0.0, 0.0));
        $this->assertFalse($zone->contains(10.5, 5.0));
        $this->assertFalse($zone->contains(5.0, -1.0));
    }

    public function test_resolve_for_prefers_type_matching_zone(): void
    {
        $fire = IncidentType::factory()->create(['name' => 'Fire', 'slug' => 'fire']);
        $rescue = IncidentType::factory()->create(['name' => 'Rescue', 'slug' => 'rescue-operation']);

        ProneArea::create(['name' => 'Rescue Zone', 'incident_type_id' => $rescue->id, 'polygon' => [[0, 0], [20, 0], [20, 20], [0, 20]]]);
        $fireZone = ProneArea::create(['name' => 'Fire Zone', 'incident_type_id' => $fire->id, 'polygon' => [[0, 0], [20, 0], [20, 20], [0, 20]]]);

        $resolved = ProneAreaService::resolveFor(5.0, 5.0, $fire->id);

        $this->assertSame($fireZone->id, $resolved->id);
    }

    public function test_resolve_for_returns_null_outside_any_zone(): void
    {
        $type = IncidentType::factory()->create();
        $this->squareZone($type);

        $this->assertNull(ProneAreaService::resolveFor(50.0, 50.0, $type->id));
    }

    public function test_incident_store_auto_tags_prone_area(): void
    {
        $fire = IncidentType::factory()->create(['name' => 'Fire', 'slug' => 'fire']);

        // A zone covering the Digos City center (lng, lat ring).
        $zone = ProneArea::create([
            'name' => 'Digos Test Zone',
            'incident_type_id' => $fire->id,
            'description' => 'Zone around the Digos City center.',
            'polygon' => [
                [125.30, 6.78],
                [125.35, 6.78],
                [125.35, 6.86],
                [125.30, 6.86],
            ],
        ]);

        $reporter = User::factory()->create(['role' => User::ROLE_RESIDENT]);

        $response = $this->actingAs($reporter)->postJson('/api/incidents', [
            'client_reference' => 'c9e5b800-0000-4000-8000-000000000001',
            'incident_type_id' => $fire->id,
            'description' => 'Fire near the market',
            'latitude' => 6.822,
            'longitude' => 125.3245,
        ]);

        $response->assertCreated()
            ->assertJsonPath('incident.prone_area.id', $zone->id);

        $this->assertSame($zone->id, EmergencyIncident::first()->prone_area_id);
    }

    public function test_prone_geojson_lists_individual_reports(): void
    {
        $this->loginAsCdrrmo();

        $type = IncidentType::factory()->create(['name' => 'Fire', 'slug' => 'fire']);
        EmergencyIncident::factory()->count(3)->at(6.75, 125.35)->create([
            'incident_type_id' => $type->id,
        ]);

        $response = $this->getJson('/map/prone-geojson');

        $response->assertOk()
            ->assertJsonPath('type', 'FeatureCollection')
            ->assertJsonCount(3, 'features')
            ->assertJsonPath('features.0.geometry.type', 'Point')
            ->assertJsonPath('features.0.properties.source', 'reports')
            ->assertJsonPath('features.0.properties.type_name', 'Fire')
            ->assertJsonPath('features.0.properties.type_slug', 'fire')
            ->assertJsonPath('features.0.properties.incident_count', 1)
            ->assertJsonPath('features.0.properties.color', ProneGeoJsonController::TYPE_COLORS['fire'])
            ->assertJsonStructure([
                'features' => [
                    '*' => [
                        'geometry' => ['type', 'coordinates'],
                        'properties' => ['id', 'name', 'type_slug', 'type_name', 'source', 'incident_count', 'report_window_days', 'created_at', 'status', 'color'],
                    ],
                ],
                'generated_at',
                'window_days',
            ]);
    }

    public function test_prone_geojson_splits_distant_reports_and_filters_bounds(): void
    {
        $this->loginAsCdrrmo();

        $type = IncidentType::factory()->create(['name' => 'Fire', 'slug' => 'fire']);
        EmergencyIncident::factory()->create(['incident_type_id' => $type->id, 'latitude' => 6.75, 'longitude' => 125.35]);
        EmergencyIncident::factory()->create(['incident_type_id' => $type->id, 'latitude' => 6.73, 'longitude' => 125.30]);
        EmergencyIncident::factory()->create(['incident_type_id' => $type->id, 'latitude' => 6.09, 'longitude' => 125.17]);

        $this->getJson('/map/prone-geojson')
            ->assertOk()
            ->assertJsonCount(2, 'features');
    }

    public function test_prone_geojson_recent_count_uses_window(): void
    {
        $this->loginAsCdrrmo();

        $type = IncidentType::factory()->create(['name' => 'Fire', 'slug' => 'fire']);
        EmergencyIncident::factory()->at(6.75, 125.35)->create(['incident_type_id' => $type->id]);
        $older = EmergencyIncident::factory()->at(6.75, 125.35)->create(['incident_type_id' => $type->id]);
        $older->forceFill(['created_at' => Carbon::now()->subDays(60)])->save();

        $this->getJson('/map/prone-geojson?days=7')
            ->assertOk()
            ->assertJsonCount(1, 'features')
            ->assertJsonPath('features.0.properties.incident_count', 1)
            ->assertJsonPath('features.0.properties.report_window_days', 7);

        $this->getJson('/map/prone-geojson?days=90')
            ->assertOk()
            ->assertJsonCount(2, 'features')
            ->assertJsonPath('features.0.properties.incident_count', 1)
            ->assertJsonPath('features.0.properties.report_window_days', 90);
    }

    public function test_api_prone_areas_serves_geojson_to_residents(): void
    {
        $reporter = User::factory()->create(['role' => User::ROLE_RESIDENT]);

        $type = IncidentType::factory()->create(['name' => 'Fire', 'slug' => 'fire']);
        EmergencyIncident::factory()->at(6.75, 125.35)->create(['incident_type_id' => $type->id]);

        $this->actingAs($reporter)->getJson('/api/prone-areas')
            ->assertOk()
            ->assertJsonPath('type', 'FeatureCollection')
            ->assertJsonStructure([
                'features' => [
                    '*' => ['geometry' => ['type', 'coordinates'], 'properties' => ['name', 'source', 'type_slug', 'type_name', 'incident_count', 'color']],
                ],
                'generated_at',
                'window_days',
            ]);

        $this->getJson('/api/prone-areas')
            ->assertUnauthorized();
    }

    public function test_prone_geojson_returns_past_reports_within_bounds(): void
    {
        $this->loginAsCdrrmo();

        $fire = IncidentType::factory()->create(['name' => 'Fire', 'slug' => 'fire']);

        ProneArea::create([
            'name' => 'Hazard Fire Zone',
            'incident_type_id' => $fire->id,
            'source' => ProneArea::SOURCE_HAZARD,
            'polygon' => [
                [125.30, 6.70],
                [125.40, 6.70],
                [125.40, 6.80],
                [125.30, 6.80],
            ],
        ]);

        EmergencyIncident::factory()->create(['incident_type_id' => $fire->id, 'latitude' => 6.75, 'longitude' => 125.35]);
        EmergencyIncident::factory()->create(['incident_type_id' => $fire->id, 'latitude' => 6.75, 'longitude' => 125.36]);
        EmergencyIncident::factory()->create(['incident_type_id' => $fire->id, 'latitude' => 6.60, 'longitude' => 125.20]);

        $this->getJson('/map/prone-geojson')
            ->assertOk()
            ->assertJsonCount(3, 'features')
            ->assertJsonPath('features.0.properties.source', 'reports')
            ->assertJsonPath('features.0.properties.incident_count', 1)
            ->assertJsonPath('features.0.geometry.type', 'Point')
            ->assertJsonPath('features.2.properties.source', ProneArea::SOURCE_HAZARD)
            ->assertJsonPath('features.2.geometry.type', 'Polygon');
    }

    public function test_prone_geojson_draws_zone_when_five_reports_within_1km(): void
    {
        $this->loginAsCdrrmo();

        $fire = IncidentType::factory()->create(['name' => 'Fire', 'slug' => 'fire']);
        EmergencyIncident::factory()->count(6)->at(6.75, 125.35)->create([
            'incident_type_id' => $fire->id,
        ]);

        $this->getJson('/map/prone-geojson')
            ->assertOk()
            ->assertJsonCount(7, 'features')
            ->assertJsonPath('features.6.geometry.type', 'Polygon')
            ->assertJsonPath('features.6.properties.name', 'Fire prone area')
            ->assertJsonPath('features.6.properties.type_slug', 'fire')
            ->assertJsonPath('features.6.properties.type_name', 'Fire')
            ->assertJsonPath('features.6.properties.incident_count', 6)
            ->assertJsonPath('features.6.properties.radius_m', 1000)
            ->assertJsonPath('features.6.properties.source', 'reports');
    }

    public function test_prone_geojson_does_not_zone_fewer_than_five_reports(): void
    {
        $this->loginAsCdrrmo();

        $fire = IncidentType::factory()->create(['name' => 'Fire', 'slug' => 'fire']);
        EmergencyIncident::factory()->count(4)->at(6.75, 125.35)->create([
            'incident_type_id' => $fire->id,
        ]);

        $this->getJson('/map/prone-geojson')
            ->assertOk()
            ->assertJsonCount(4, 'features')
            ->assertJsonPath('features.0.geometry.type', 'Point');
    }
}
