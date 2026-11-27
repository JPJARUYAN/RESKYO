<?php

namespace Tests\Feature;

use App\Jobs\AssessIncident;
use App\Livewire\Incidents\Detail;
use App\Models\Barangay;
use App\Models\EmergencyIncident;
use App\Models\IncidentType;
use App\Models\User;
use App\Services\AiAssessmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Chapter II 2.5.1.4 — AI Initial Assessment.
 *
 * The module produces a preliminary classification, extracted location and
 * urgency rating. It never verifies or dispatches anything on its own.
 */
class AiAssessmentTest extends TestCase
{
    use RefreshDatabase;

    private function type(string $slug = 'fire'): IncidentType
    {
        return IncidentType::factory()->create([
            'name' => ucfirst(str_replace('-', ' ', $slug)),
            'slug' => $slug,
        ]);
    }

    private function incident(array $attributes = []): EmergencyIncident
    {
        return EmergencyIncident::factory()->create($attributes);
    }

    public function test_the_local_model_classifies_a_fire_and_rates_its_urgency(): void
    {
        $incident = $this->incident([
            'incident_type_id' => $this->type('fire')->id,
            'description' => 'Fire spreading toward the residential block, people are trapped.',
        ]);

        $assessed = app(AiAssessmentService::class)->assess($incident);

        $this->assertSame(EmergencyIncident::AI_COMPLETED, $assessed->ai_status);
        $this->assertSame('fire', $assessed->ai_category);
        $this->assertSame(EmergencyIncident::URGENCY_CRITICAL, $assessed->ai_urgency);
        $this->assertSame(AiAssessmentService::PROVIDER_HEURISTIC, $assessed->ai_provider);
        $this->assertGreaterThanOrEqual(50, $assessed->ai_confidence);
        $this->assertNotNull($assessed->ai_summary);
        $this->assertNotNull($assessed->ai_assessed_at);
    }

    public function test_a_medical_report_is_classified_from_its_description(): void
    {
        $incident = $this->incident([
            'incident_type_id' => $this->type('other')->id,
            'description' => 'An unconscious man collapsed in front of the market, not breathing.',
        ]);

        $assessed = app(AiAssessmentService::class)->assess($incident);

        $this->assertSame('medical-emergency', $assessed->ai_category);
        $this->assertSame(EmergencyIncident::URGENCY_CRITICAL, $assessed->ai_urgency);
    }

    public function test_the_extracted_location_prefers_a_named_barangay(): void
    {
        Barangay::factory()->create(['name' => 'Digos Proper']);

        $incident = $this->incident([
            'incident_type_id' => $this->type('fire')->id,
            'description' => 'Smoke coming from a house near Digos Proper market.',
        ]);

        $assessed = app(AiAssessmentService::class)->assess($incident);

        $this->assertSame('Digos Proper', $assessed->ai_extracted_location);
    }

    public function test_an_api_report_gets_an_assessment_after_submission(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_RESIDENT]);
        $token = $user->createToken('test')->plainTextToken;
        $type = $this->type('fire');

        $this->withToken($token)->postJson('/api/incidents', [
            'client_reference' => 'a1b2c3d4-0000-0000-0000-000000000321',
            'incident_type_id' => $type->id,
            'description' => 'A fire is burning beside the public market.',
            'latitude' => 6.822,
            'longitude' => 125.3245,
        ])->assertCreated();

        $incident = EmergencyIncident::sole();

        $this->assertSame(EmergencyIncident::AI_COMPLETED, $incident->ai_status);
        $this->assertSame('fire', $incident->ai_category);
        $this->assertNotNull($incident->ai_summary);
        // The assessment must not change the review workflow.
        $this->assertSame(EmergencyIncident::STATUS_PENDING_VERIFICATION, $incident->status);
        $this->assertNull($incident->verified_at);
    }

    public function test_the_job_is_queued_when_a_report_is_stored(): void
    {
        Queue::fake();

        $user = User::factory()->create(['role' => User::ROLE_RESIDENT]);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->postJson('/api/incidents', [
            'client_reference' => 'a1b2c3d4-0000-0000-0000-000000000322',
            'incident_type_id' => $this->type()->id,
            'description' => 'Fire near the plaza.',
            'latitude' => 6.822,
            'longitude' => 125.3245,
        ])->assertCreated();

        Queue::assertPushed(AssessIncident::class);
    }

    public function test_an_openai_compatible_provider_is_used_when_configured(): void
    {
        config([
            'services.ai.provider' => 'openai',
            'services.ai.key' => 'test-key',
            'services.ai.endpoint' => 'https://api.openai.test/v1/chat/completions',
        ]);

        Http::fake([
            'api.openai.test/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'category' => 'medical-emergency',
                            'confidence' => 88,
                            'urgency' => 'critical',
                            'location' => 'Rizal Avenue',
                            'summary' => 'Unconscious patient needs immediate medical response.',
                        ]),
                    ],
                ]],
            ], 200),
        ]);

        $incident = $this->incident([
            'incident_type_id' => $this->type('other')->id,
            'description' => 'Someone is unconscious along Rizal Avenue.',
        ]);

        $assessed = app(AiAssessmentService::class)->assess($incident);

        $this->assertSame(AiAssessmentService::PROVIDER_OPENAI, $assessed->ai_provider);
        $this->assertSame('medical-emergency', $assessed->ai_category);
        $this->assertSame(88.0, $assessed->ai_confidence);
        $this->assertSame(EmergencyIncident::URGENCY_CRITICAL, $assessed->ai_urgency);
        $this->assertSame('Rizal Avenue', $assessed->ai_extracted_location);
        $this->assertNull($assessed->ai_error);

        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer test-key'));
    }

    public function test_a_provider_failure_falls_back_to_the_local_model(): void
    {
        config([
            'services.ai.provider' => 'openai',
            'services.ai.key' => 'test-key',
            'services.ai.endpoint' => 'https://api.openai.test/v1/chat/completions',
        ]);

        Http::fake([
            'api.openai.test/*' => Http::response('upstream unavailable', 503),
        ]);

        $incident = $this->incident([
            'incident_type_id' => $this->type('fire')->id,
            'description' => 'Burning house near the plaza.',
        ]);

        $assessed = app(AiAssessmentService::class)->assess($incident);

        $this->assertSame(AiAssessmentService::PROVIDER_HEURISTIC, $assessed->ai_provider);
        $this->assertSame('fire', $assessed->ai_category);
        $this->assertStringContainsString('HTTP 503', $assessed->ai_error);
        $this->assertSame(EmergencyIncident::AI_COMPLETED, $assessed->ai_status);
    }

    public function test_the_operator_can_re_run_the_assessment_from_the_detail_page(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_CDRRMO]);
        $incident = $this->incident([
            'incident_type_id' => $this->type('fire')->id,
            'description' => 'Fire near the market.',
        ]);

        $this->assertNull($incident->ai_status);

        Livewire::actingAs($admin)
            ->test(Detail::class, ['incident' => $incident])
            ->call('runAiAssessment')
            ->assertSee('AI Initial Assessment');

        $incident->refresh();
        $this->assertSame(EmergencyIncident::AI_COMPLETED, $incident->ai_status);
        $this->assertSame('fire', $incident->ai_category);
    }
}
