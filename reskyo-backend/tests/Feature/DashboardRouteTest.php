<?php

namespace Tests\Feature;

use App\Models\Barangay;
use App\Models\EmergencyIncident;
use App\Models\IncidentType;
use App\Models\PartnerAgency;
use App\Models\User;
use App\Models\VolunteerResponder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardRouteTest extends TestCase
{
    use RefreshDatabase;

    private function cdrrmo(): User
    {
        return User::factory()->create(['role' => User::ROLE_CDRRMO]);
    }

    private function loginAsCdrrmo(): static
    {
        $user = $this->cdrrmo();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect();

        return $this;
    }

    public function test_all_dashboard_pages_render(): void
    {
        $this->seed();
        $this->loginAsCdrrmo();

        foreach ([
            '/dashboard',
            '/incidents',
            '/map',
            '/responders',
            '/dispatch',
            '/notifications',
            '/agencies',
            '/monitoring',
            '/reports',
            '/users',
        ] as $uri) {
            $this->get($uri)->assertOk();
        }
    }

    public function test_incident_detail_page_renders(): void
    {
        $type = IncidentType::factory()->create();
        $barangay = Barangay::factory()->create();
        $reporter = User::factory()->create(['role' => User::ROLE_RESIDENT]);

        $incident = EmergencyIncident::factory()->at(6.822, 125.3245)->create([
            'incident_type_id' => $type->id,
            'barangay_id' => $barangay->id,
            'reporter_id' => $reporter->id,
            'status' => EmergencyIncident::STATUS_PENDING_VERIFICATION,
        ]);

        $this->loginAsCdrrmo()
            ->get(route('incidents.show', $incident->id))
            ->assertOk()
            ->assertSee('Incident #'.$incident->id);
    }

    public function test_map_geojson_returns_active_incidents(): void
    {
        $type = IncidentType::factory()->create();
        $reporter = User::factory()->create(['role' => User::ROLE_RESIDENT]);

        EmergencyIncident::factory()->at(6.75, 125.35)->create([
            'incident_type_id' => $type->id,
            'reporter_id' => $reporter->id,
            'status' => EmergencyIncident::STATUS_ONGOING,
        ]);
        EmergencyIncident::factory()->at(6.8, 125.32)->create([
            'incident_type_id' => $type->id,
            'reporter_id' => $reporter->id,
            'status' => EmergencyIncident::STATUS_RESOLVED,
        ]);
        // Outside the Digos City bounding box, so the map must ignore it.
        EmergencyIncident::factory()->at(5.0, 125.0)->create([
            'incident_type_id' => $type->id,
            'reporter_id' => $reporter->id,
            'status' => EmergencyIncident::STATUS_ONGOING,
        ]);

        $response = $this->loginAsCdrrmo()->getJson('/map/geojson')->assertOk();

        $features = $response->json('features');
        $this->assertCount(2, $features);
        $this->assertSame(EmergencyIncident::STATUS_ONGOING, $features[0]['properties']['status']);
        $this->assertSame([125.35, 6.75], $features[0]['geometry']['coordinates']);
        $this->assertSame(EmergencyIncident::STATUS_RESOLVED, $features[1]['properties']['status']);
    }

    public function test_report_pdf_downloads(): void
    {
        $type = IncidentType::factory()->create();
        EmergencyIncident::factory()->at(6.822, 125.3245)->create([
            'incident_type_id' => $type->id,
            'reporter_id' => User::factory()->create(['role' => User::ROLE_RESIDENT])->id,
        ]);

        $this->loginAsCdrrmo()
            ->get('/reports/pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_dispatch_board_lists_available_responders(): void
    {
        VolunteerResponder::factory()->create();

        $this->loginAsCdrrmo()
            ->get('/dispatch')
            ->assertOk();
    }

    public function test_agencies_index_shows_agencies(): void
    {
        PartnerAgency::create(['name' => 'BFP Digos', 'type' => 'bfp']);

        $this->loginAsCdrrmo()
            ->get('/agencies')
            ->assertOk()
            ->assertSee('BFP Digos');
    }
}
