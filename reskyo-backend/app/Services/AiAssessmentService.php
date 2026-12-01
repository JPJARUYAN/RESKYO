<?php

namespace App\Services;

use App\Models\Barangay;
use App\Models\EmergencyIncident;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Chapter II 2.5.1.4 — AI Initial Assessment.
 *
 * Produces a preliminary classification, extracted location text and urgency
 * rating from the reporter's description, chosen type, GPS fix and photo. It
 * is advisory only: nothing here verifies, dispatches or changes status.
 *
 * When an OpenAI-compatible endpoint + key are configured the report and photo
 * are sent to that service. Otherwise a deterministic local text model is
 * used, so the assessment always works offline and in the test suite.
 */
class AiAssessmentService
{
    public const PROVIDER_HEURISTIC = 'heuristic';

    public const PROVIDER_OPENAI = 'openai';

    /**
     * Category keywords. The reporter's chosen type gets a bonus score, but
     * explicit language in the description can still override it.
     *
     * @var array<string, array<string, int>>
     */
    private const CATEGORY_KEYWORDS = [
        'vehicular-accident' => [
            'vehicular' => 3, 'accident' => 3, 'collision' => 3, 'crash' => 3,
            'motorcycle' => 2, 'truck' => 2, 'jeepney' => 2, 'hit by' => 3,
            'road' => 1, 'driver' => 1,
        ],
        'medical-emergency' => [
            'medical' => 3, 'injured' => 2, 'injury' => 2, 'bleeding' => 3,
            'unconscious' => 4, 'not breathing' => 5, 'cardiac' => 5,
            'heart attack' => 5, 'stroke' => 4, 'collapsed' => 3,
            'pregnant' => 2, 'ambulance' => 2, 'fainted' => 3, 'sick' => 1,
            'wound' => 2,
        ],
        'fire' => [
            'fire' => 3, 'burning' => 3, 'smoke' => 2, 'blaze' => 3,
            'flames' => 3, 'explosion' => 3, 'gas leak' => 2, 'burned' => 2,
        ],
        'rescue-operation' => [
            'rescue' => 3, 'trapped' => 4, 'drowning' => 5, 'stranded' => 2,
            'missing' => 2, 'landslide' => 3, 'flood' => 2, 'earthquake' => 2,
            'collapsed structure' => 3, 'stuck' => 2,
        ],
        'other' => [],
    ];

    /**
     * Urgency signals with their weights.
     *
     * @var array<string, int>
     */
    private const URGENCY_KEYWORDS = [
        'not breathing' => 6, 'no pulse' => 6, 'multiple casualties' => 6,
        'unconscious' => 5, 'cardiac' => 5, 'heart attack' => 5,
        'drowning' => 5, 'explosion' => 5, 'severe bleeding' => 5,
        'trapped' => 4, 'fire' => 4, 'burning' => 4, 'stroke' => 4,
        'bleeding' => 3, 'collapsed' => 3, 'pregnant' => 3, 'baby' => 3,
        'child' => 2, 'injured' => 2, 'accident' => 2, 'collision' => 3,
        'stranded' => 2, 'flood' => 2, 'smoke' => 2, 'gas leak' => 2,
        'electrified' => 3, 'minor' => -2, 'small' => -1,
    ];

    /**
     * Run (or re-run) the assessment and persist the result on the incident.
     */
    public function assess(EmergencyIncident $incident): EmergencyIncident
    {
        $incident->loadMissing(['incidentType', 'barangay']);

        $incident->forceFill(['ai_status' => EmergencyIncident::AI_QUEUED])->save();

        $error = null;

        try {
            $result = $this->provider() === self::PROVIDER_OPENAI && filled(config('services.ai.key'))
                ? $this->assessWithOpenAi($incident)
                : $this->assessLocally($incident);
        } catch (Throwable $e) {
            Log::warning('AI assessment provider failed; using the local model', [
                'incident_id' => $incident->id,
                'error' => $e->getMessage(),
            ]);

            $error = Str::limit($e->getMessage(), 500);
            $result = $this->assessLocally($incident);
        }

        $incident->forceFill([
            'ai_status' => EmergencyIncident::AI_COMPLETED,
            'ai_category' => $result['category'],
            'ai_confidence' => $result['confidence'],
            'ai_urgency' => $result['urgency'],
            'ai_extracted_location' => $result['location'],
            'ai_summary' => $result['summary'],
            'ai_responder_notes' => $result['responder_notes'] ?? null,
            'ai_provider' => $result['provider'],
            'ai_error' => $error,
            'ai_assessed_at' => now(),
        ])->save();

        return $incident->refresh();
    }

    private function provider(): string
    {
        return (string) config('services.ai.provider', self::PROVIDER_HEURISTIC);
    }

    /**
     * Local text model. Deterministic, explainable and available without any
     * external service or API key.
     *
     * @return array{category: string, confidence: float, urgency: string, location: ?string, summary: string, responder_notes: ?string, provider: string}
     */
    public function assessLocally(EmergencyIncident $incident): array
    {
        $reportedSlug = $incident->incidentType?->slug ?? 'other';
        $description = Str::lower((string) $incident->description);
        $text = $description.' '.Str::lower((string) $incident->incidentType?->name);

        $scores = [];
        foreach (self::CATEGORY_KEYWORDS as $slug => $keywords) {
            foreach ($keywords as $keyword => $weight) {
                if (str_contains($text, $keyword)) {
                    $scores[$slug] = ($scores[$slug] ?? 0) + $weight;
                }
            }
        }

        // Trust the reporter's own choice unless the description points
        // strongly at something else.
        $scores[$reportedSlug] = ($scores[$reportedSlug] ?? 0) + 2;

        arsort($scores);
        $category = (string) array_key_first($scores);
        $topScore = (int) reset($scores);
        $category = $topScore >= 2 ? $category : $reportedSlug;

        $urgencyScore = $this->urgencyScore($description, $category);
        $urgency = match (true) {
            $urgencyScore >= 8 => EmergencyIncident::URGENCY_CRITICAL,
            $urgencyScore >= 4 => EmergencyIncident::URGENCY_HIGH,
            $urgencyScore >= 2 => EmergencyIncident::URGENCY_MODERATE,
            default => EmergencyIncident::URGENCY_LOW,
        };

        $confidence = min(95, 40 + ($topScore * 10) + ($category === $reportedSlug ? 10 : 0));
        if (Str::wordCount((string) $incident->description) < 4) {
            $confidence = max(35, $confidence - 15);
        }

        $location = $this->extractLocation($incident);

        $summary = sprintf(
            '%s detected with %s urgency (%d%% confidence). %s',
            $this->categoryLabel($category),
            ucfirst($urgency),
            $confidence,
            $location
                ? 'Location mentioned: '.$location.'.'
                : 'No place name in the text; use the device GPS and the map.'
        );

        if (Str::wordCount((string) $incident->description) < 4) {
            $summary .= ' The description is brief — verify the details with the reporter.';
        }

        return [
            'category' => $category,
            'confidence' => (float) $confidence,
            'urgency' => $urgency,
            'location' => $location,
            'summary' => $summary,
            'responder_notes' => $this->localResponderNotes($category, $urgency, $location),
            'provider' => self::PROVIDER_HEURISTIC,
        ];
    }

    /**
     * Scene note for the responding team. Rule based on purpose: it is written
     * from the classified type, urgency and extracted location, so it still
     * appears when no AI provider is configured.
     */
    private function localResponderNotes(string $category, string $urgency, ?string $location): string
    {
        $lead = match ($category) {
            'fire' => 'Smoke, heat and structural collapse are the main hazards. Approach from upwind, confirm the floor and whether anyone is trapped, and establish a water source before entry.',
            'medical-emergency' => 'Confirm responsiveness and breathing on arrival, note the time of collapse, and check for medication or a medical alert tag.',
            'vehicular-accident' => 'Expect moving traffic, fuel leaks and casualties still inside the vehicles. Secure the lane before extrication and count the patients.',
            'rescue-operation' => 'Confirm how many people are missing and their last known location. Do not enter a collapsed or confined space until it is stabilized.',
            default => 'Approach from a safe distance, confirm what is actually happening, and request additional units if the scene is unclear.',
        };

        $parts = [$lead];

        if ($location) {
            $parts[] = 'Location mentioned in the report: '.$location.'.';
        }

        if ($urgency === EmergencyIncident::URGENCY_CRITICAL) {
            $parts[] = 'Critical report: request backup before you engage.';
        }

        return Str::limit(implode(' ', $parts), 500);
    }

    /**
     * Ask an OpenAI-compatible chat/vision endpoint for the assessment.
     *
     * @return array{category: string, confidence: float, urgency: string, location: ?string, summary: string, responder_notes: ?string, provider: string}
     */
    private function assessWithOpenAi(EmergencyIncident $incident): array
    {
        $endpoint = (string) config('services.ai.endpoint', 'https://api.openai.com/v1/chat/completions');
        $model = (string) config('services.ai.model', 'gpt-4o-mini');

        $content = [[
            'type' => 'text',
            'text' => trim(sprintf(
                "Reported incident type: %s\nGPS: %.5f, %.5f\nBarangay: %s\nDescription: %s",
                $incident->incidentType?->name ?? 'Unknown',
                $incident->latitude,
                $incident->longitude,
                $incident->barangay?->name ?? 'Unknown',
                $incident->description
            )),
        ]];

        if ($incident->photo) {
            $disk = Storage::disk('public');
            if ($disk->exists($incident->photo)) {
                $mime = $disk->mimeType($incident->photo) ?: 'image/jpeg';
                $content[] = [
                    'type' => 'image_url',
                    'image_url' => [
                        'url' => 'data:'.$mime.';base64,'.base64_encode($disk->get($incident->photo)),
                    ],
                ];
            }
        }

        $response = Http::withToken((string) config('services.ai.key'))
            ->acceptJson()
            ->timeout(30)
            ->post($endpoint, [
                'model' => $model,
                'temperature' => 0.2,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You are an emergency triage assistant for the Digos City CDRRMO. '
                            .'Return ONLY a JSON object with keys: category (one of vehicular-accident, '
                            .'medical-emergency, fire, rescue-operation, other), confidence (0-100), '
                            .'urgency (low, moderate, high, critical), location (string or null), '
                            .'summary (one or two sentences for the duty officer), '
                            .'responder_notes (one or two sentences for the team at the scene: hazards, '
                            .'safe approach, what to confirm on arrival; do not list equipment). '
                            .'This is a preliminary suggestion, not a verification.',
                    ],
                    ['role' => 'user', 'content' => $content],
                ],
            ]);

        if ($response->failed()) {
            throw new \RuntimeException(sprintf(
                'AI provider returned HTTP %d: %s',
                $response->status(),
                Str::limit(trim($response->body()), 240)
            ));
        }

        $raw = (string) $response->json('choices.0.message.content', '');
        $raw = trim(preg_replace('/^```(?:json)?|```$/m', '', $raw) ?? $raw);
        $data = json_decode($raw, true);

        if (! is_array($data)) {
            throw new \RuntimeException('AI provider returned a non-JSON assessment.');
        }

        $category = (string) ($data['category'] ?? 'other');
        if (! array_key_exists($category, self::CATEGORY_KEYWORDS)) {
            $category = 'other';
        }

        $urgency = (string) ($data['urgency'] ?? EmergencyIncident::URGENCY_MODERATE);
        if (! in_array($urgency, [
            EmergencyIncident::URGENCY_LOW,
            EmergencyIncident::URGENCY_MODERATE,
            EmergencyIncident::URGENCY_HIGH,
            EmergencyIncident::URGENCY_CRITICAL,
        ], true)) {
            $urgency = EmergencyIncident::URGENCY_MODERATE;
        }

        return [
            'category' => $category,
            'confidence' => (float) min(100, max(0, (float) ($data['confidence'] ?? 60))),
            'urgency' => $urgency,
            'location' => filled($data['location'] ?? null) ? Str::limit((string) $data['location'], 200) : null,
            'summary' => Str::limit((string) ($data['summary'] ?? 'Preliminary assessment generated by the AI provider.'), 500),
            'responder_notes' => filled($data['responder_notes'] ?? null)
                ? Str::limit((string) $data['responder_notes'], 500)
                : null,
            'provider' => self::PROVIDER_OPENAI,
        ];
    }

    private function urgencyScore(string $description, string $category): int
    {
        $score = match ($category) {
            'fire' => 2,
            'rescue-operation' => 2,
            'medical-emergency' => 1,
            'vehicular-accident' => 1,
            default => 0,
        };

        foreach (self::URGENCY_KEYWORDS as $keyword => $weight) {
            if (str_contains($description, $keyword)) {
                $score += $weight;
            }
        }

        return $score;
    }

    /**
     * Pull a place name from the description, then fall back to the barangay
     * the device GPS resolved to.
     */
    private function extractLocation(EmergencyIncident $incident): ?string
    {
        $description = (string) $incident->description;

        $barangays = Barangay::query()->get()
            ->sortByDesc(fn (Barangay $barangay) => strlen($barangay->name));

        foreach ($barangays as $barangay) {
            if ($barangay->name !== '' && Str::contains(Str::lower($description), Str::lower($barangay->name))) {
                return $barangay->name;
            }
        }

        if (preg_match('/\b(?:near|at|beside|in front of|along|inside)\s+([A-Za-z0-9][^.,;\n]{2,60})/i', $description, $matches)) {
            $place = trim($matches[1]);
            if (! in_array(Str::lower($place), ['the', 'a', 'an', 'the area', 'our area'], true)) {
                return $place;
            }
        }

        return $incident->barangay?->name;
    }

    private function categoryLabel(string $slug): string
    {
        return match ($slug) {
            'vehicular-accident' => 'Vehicular accident',
            'medical-emergency' => 'Medical emergency',
            'fire' => 'Fire',
            'rescue-operation' => 'Rescue operation',
            default => 'Emergency',
        };
    }
}
