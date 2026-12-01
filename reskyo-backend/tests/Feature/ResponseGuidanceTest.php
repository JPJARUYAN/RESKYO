<?php

namespace Tests\Feature;

use App\Models\Dispatch;
use App\Models\EmergencyIncident;
use App\Models\IncidentType;
use App\Models\User;
use App\Models\VolunteerResponder;
use App\Services\ResponseGuidanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Chapter III 3.2.2 — responder guidance (equipment checklist + AI scene note).
 *
 * The checklist is rule based and must survive without a provider; the AI note
 * is optional context that never replaces it.
 */
class ResponseGuidanceTest extends TestCase
{
    use RefreshDatabase;

    private function incident(string $slug, array $attributes = []): EmergencyIncident
    {
        $type = IncidentType::factory()->create([
            'name' => ucfirst(str_replace('-', ' ', $slug)),
            'slug' => $slug,
        ]);

        return EmergencyIncident::factory()->create(array_merge([
            'incident_type_id' => $type->id,
        ], $attributes));
    }

    public function test_each_incident_type_gets_its_own_kit_plus_the_common_items(): void
    {
        $expected = [
            'fire' => 'Fire extinguisher',
            'medical-emergency' => 'First aid kit',
            'vehicular-accident' => 'Traffic cones, warning triangles and reflective vest',
            'rescue-operation' => 'Rope, harness and carabiners',
            'other' => 'Multi-tool',
        ];

        $service = app(ResponseGuidanceService::class);

        foreach ($expected as $slug => $item) {
            $guidance = $service->forIncident($this->incident($slug));

            $this->assertSame($slug, $guidance['type']);
            $this->assertContains($item, $guidance['equipment'], "Missing {$item} for {$slug}");
            $this->assertContains('Radio and charged phone', $guidance['equipment']);
            $this->assertContains('Responder ID', $guidance['equipment']);
            $this->assertContains('Gloves', $guidance['equipment']);
            $this->assertNotEmpty($guidance['safety']);
            $this->assertSame(
                $guidance['equipment'],
                array_values(array_unique($guidance['equipment'])),
                'The checklist must not repeat an item.'
            );
            $this->assertSame(ResponseGuidanceService::ADVISORY, $guidance['disclaimer']);
        }
    }

    public function test_an_unknown_type_falls_back_to_the_general_kit(): void
    {
        $guidance = app(ResponseGuidanceService::class)
            ->forIncident($this->incident('landslide-watch'));

        $this->assertSame('landslide-watch', $guidance['type']);
        $this->assertContains('First aid kit', $guidance['equipment']);
        $this->assertContains('Flashlight', $guidance['equipment']);
        $this->assertNotEmpty($guidance['safety']);
    }

    public function test_a_critical_report_puts_the_backup_reminder_first(): void
    {
        $guidance = app(ResponseGuidanceService::class)->forIncident(
            $this->incident('fire', ['ai_urgency' => EmergencyIncident::URGENCY_CRITICAL])
        );

        $this->assertSame(
            'Critical report: request backup before you engage.',
            $guidance['safety'][0]
        );
    }

    public function test_the_ai_scene_note_and_provider_are_passed_through(): void
    {
        $guidance = app(ResponseGuidanceService::class)->forIncident(
            $this->incident('medical-emergency', [
                'ai_responder_notes' => 'Patient is on the second floor; the stairwell is narrow.',
                'ai_provider' => 'openai',
            ])
        );

        $this->assertSame(
            'Patient is on the second floor; the stairwell is narrow.',
            $guidance['ai_notes']
        );
        $this->assertSame('openai', $guidance['ai_provider']);
    }

    public function test_the_checklist_still_renders_without_an_ai_note(): void
    {
        $guidance = app(ResponseGuidanceService::class)->forIncident($this->incident('fire'));

        $this->assertNull($guidance['ai_notes']);
        $this->assertNull($guidance['ai_provider']);
        $this->assertContains('Fire extinguisher', $guidance['equipment']);
    }

    public function test_the_dispatch_api_returns_guidance_for_each_assignment(): void
    {
        $responderUser = User::factory()->create(['role' => User::ROLE_VOLUNTEER_RESPONDER]);
        $responder = VolunteerResponder::factory()->create(['user_id' => $responderUser->id]);

        $incident = $this->incident('vehicular-accident', [
            'status' => EmergencyIncident::STATUS_DISPATCHED,
        ]);

        Dispatch::create([
            'incident_id' => $incident->id,
            'volunteer_responder_id' => $responder->id,
            'status' => Dispatch::STATUS_ASSIGNED,
            'assigned_at' => now(),
        ]);

        $this->withToken($responderUser->createToken('test')->plainTextToken)
            ->getJson('/api/dispatches')
            ->assertOk()
            ->assertJsonPath('dispatches.0.guidance.type', 'vehicular-accident')
            ->assertJsonPath('dispatches.0.guidance.label', 'Vehicular accident')
            ->assertJsonPath('dispatches.0.guidance.disclaimer', ResponseGuidanceService::ADVISORY)
            ->assertJsonFragment(['Traffic cones, warning triangles and reflective vest'])
            ->assertJsonFragment(['Radio and charged phone']);
    }

    public function test_a_status_update_keeps_the_incident_and_guidance(): void
    {
        $responderUser = User::factory()->create(['role' => User::ROLE_VOLUNTEER_RESPONDER]);
        $responder = VolunteerResponder::factory()->create(['user_id' => $responderUser->id]);

        $incident = $this->incident('fire', [
            'status' => EmergencyIncident::STATUS_DISPATCHED,
        ]);

        $dispatch = Dispatch::create([
            'incident_id' => $incident->id,
            'volunteer_responder_id' => $responder->id,
            'status' => Dispatch::STATUS_ASSIGNED,
            'assigned_at' => now(),
        ]);

        $this->withToken($responderUser->createToken('test')->plainTextToken)
            ->patchJson("/api/dispatches/{$dispatch->id}", ['status' => Dispatch::STATUS_ACCEPTED])
            ->assertOk()
            ->assertJsonPath('dispatch.status', Dispatch::STATUS_ACCEPTED)
            ->assertJsonPath('dispatch.incident.id', $incident->id)
            ->assertJsonPath('dispatch.guidance.type', 'fire')
            ->assertJsonPath('dispatch.guidance.label', 'Fire')
            ->assertJsonFragment(['Fire extinguisher']);
    }
}
