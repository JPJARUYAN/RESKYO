<?php

namespace Tests\Feature;

use App\Livewire\Responders\Index as RespondersIndex;
use App\Livewire\Vehicles\Index as VehiclesIndex;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VolunteerResponder;
use App\Services\ResponderGroupingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Chapter II 1.1 / 1.4.1 / 2.5.1.12: responders are grouped into vehicles and
 * nearby responders collapse into one map marker.
 */
class VehicleGroupingTest extends TestCase
{
    use RefreshDatabase;

    private const LAT = 6.822;

    private const LNG = 125.3245;

    private function responder(float $lat, float $lng, array $attributes = []): VolunteerResponder
    {
        return VolunteerResponder::factory()
            ->at($lat, $lng)
            ->create($attributes);
    }

    public function test_responders_in_the_same_vehicle_share_one_marker(): void
    {
        $vehicle = Vehicle::factory()->create(['name' => 'Rescue 1', 'plate_number' => 'ABC 1234']);

        $a = $this->responder(self::LAT, self::LNG, ['vehicle_id' => $vehicle->id]);
        $b = $this->responder(self::LAT + 0.01, self::LNG + 0.01, ['vehicle_id' => $vehicle->id]);

        $responders = VolunteerResponder::with('user', 'assignedBarangay', 'vehicle')
            ->whereIn('id', [$a->id, $b->id])
            ->get();

        $features = (new ResponderGroupingService)->features($responders);

        $this->assertCount(1, $features);
        $this->assertSame('vehicle', $features[0]['properties']['group_type']);
        $this->assertSame(2, $features[0]['properties']['group_size']);
        $this->assertSame($vehicle->id, $features[0]['properties']['vehicle_id']);
        $this->assertStringContainsString('Rescue 1', $features[0]['properties']['name']);
    }

    public function test_unassigned_responders_within_proximity_are_clustered(): void
    {
        $a = $this->responder(self::LAT, self::LNG);
        $b = $this->responder(self::LAT + 0.0005, self::LNG + 0.0005);
        $far = $this->responder(self::LAT + 0.05, self::LNG + 0.05);

        $responders = VolunteerResponder::with('user', 'assignedBarangay', 'vehicle')
            ->whereIn('id', [$a->id, $b->id, $far->id])
            ->get();

        $features = (new ResponderGroupingService)->features($responders);

        $this->assertCount(2, $features);

        $group = collect($features)->firstWhere('properties.group_type', 'proximity');
        $single = collect($features)->firstWhere('properties.group_type', 'responder');

        $this->assertNotNull($group);
        $this->assertSame(2, $group['properties']['group_size']);
        $this->assertSame(1, $single['properties']['group_size']);
    }

    public function test_responder_admin_can_assign_a_vehicle(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_CDRRMO]);
        $vehicle = Vehicle::factory()->create();
        $user = User::factory()->create(['role' => User::ROLE_VOLUNTEER_RESPONDER]);
        $responder = VolunteerResponder::factory()->create(['user_id' => $user->id]);

        $this->actingAs($admin);

        Livewire::test(RespondersIndex::class)
            ->call('edit', $responder->id)
            ->set('vehicleId', (string) $vehicle->id)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame($vehicle->id, $responder->fresh()->vehicle_id);
    }

    public function test_vehicle_admin_can_create_and_delete_a_vehicle(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_CDRRMO]);
        $this->actingAs($admin);

        Livewire::test(VehiclesIndex::class)
            ->call('openCreate')
            ->set('name', 'Ambulance 2')
            ->set('plateNumber', 'xyz 987')
            ->set('capacity', 3)
            ->call('save')
            ->assertHasNoErrors();

        $vehicle = Vehicle::where('name', 'Ambulance 2')->firstOrFail();
        $this->assertSame('XYZ 987', $vehicle->plate_number);

        $responder = $this->responder(self::LAT, self::LNG, ['vehicle_id' => $vehicle->id]);

        Livewire::test(VehiclesIndex::class)
            ->call('delete', $vehicle->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('vehicles', ['id' => $vehicle->id]);
        $this->assertNull($responder->fresh()->vehicle_id);
    }

    public function test_responder_geojson_endpoint_returns_grouped_features(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_CDRRMO]);
        $vehicle = Vehicle::factory()->create();
        $this->responder(self::LAT, self::LNG, ['vehicle_id' => $vehicle->id]);
        $this->responder(self::LAT + 0.001, self::LNG + 0.001, ['vehicle_id' => $vehicle->id]);

        $response = $this->actingAs($admin)
            ->getJson(route('map.responder-geojson'))
            ->assertOk();

        $features = $response->json('features');

        $this->assertCount(1, $features);
        $this->assertSame('vehicle', $features[0]['properties']['group_type']);
        $this->assertSame(2, $features[0]['properties']['group_size']);
    }
}
