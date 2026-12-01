<?php

namespace App\Services;

use App\Models\EmergencyIncident;

/**
 * Chapter III 3.2.2 — responder guidance.
 *
 * Two separate layers, on purpose:
 *
 *  1. The equipment checklist and safety reminders are rule based on the
 *     reported incident type. They must work with no network, no API key and
 *     no AI provider, because a responder may read them while already en route
 *     with a poor mobile signal.
 *  2. The scene note comes from the AI assessment (local model or configured
 *     provider). It adds context but never replaces the checklist and never
 *     blocks the dispatch: when it is missing the checklist still renders.
 *
 * Everything here is advisory. The responder and the duty officer still decide.
 */
class ResponseGuidanceService
{
    public const ADVISORY = 'Advisory only — the responder decides what to bring.';

    /**
     * Equipment every responder carries regardless of the incident type.
     *
     * @var array<int, string>
     */
    private const COMMON_EQUIPMENT = [
        'Radio and charged phone',
        'Responder ID',
        'Gloves',
    ];

    /**
     * Per incident-type kit and safety reminders, keyed by incident type slug.
     *
     * @var array<string, array{equipment: array<int, string>, safety: array<int, string>}>
     */
    private const KITS = [
        'fire' => [
            'equipment' => [
                'Fire extinguisher',
                'Hose, nozzle and hydrant access',
                'Pry bar or axe for entry',
                'Helmet, turnout gear and boots',
                'Self-contained breathing apparatus (if available)',
            ],
            'safety' => [
                'Do not enter a burning structure without breathing apparatus and a partner.',
                'Keep an exit behind you and watch for structural collapse.',
                'Treat downed power lines as live and keep the public back.',
            ],
        ],
        'medical-emergency' => [
            'equipment' => [
                'First aid kit',
                'Automated external defibrillator (if available)',
                'Stretcher and spinal board',
                'Mask, eye protection and sterile gloves',
                'Oxygen kit (if available)',
                'Blanket',
            ],
            'safety' => [
                'Check responsiveness and breathing before moving the patient.',
                'Do not move a suspected spinal injury unless there is immediate danger.',
                'Note the time the patient collapsed and any medication found.',
            ],
        ],
        'vehicular-accident' => [
            'equipment' => [
                'Traffic cones, warning triangles and reflective vest',
                'Pry bar and cutting tools for extrication',
                'First aid kit and cervical collar',
                'Spinal board and stretcher',
                'Fire extinguisher',
                'Flashlight or scene lighting',
            ],
            'safety' => [
                'Secure the scene and set up traffic control before assisting.',
                'Watch for fuel leaks, smoke and the risk of fire.',
                'Do not move casualties unless fire or traffic forces it.',
            ],
        ],
        'rescue-operation' => [
            'equipment' => [
                'Rope, harness and carabiners',
                'Helmet, gloves and safety boots',
                'Pry bar, axe and cutting tools',
                'Portable lighting',
                'Stretcher and first aid kit',
                'Radio with spare battery',
            ],
            'safety' => [
                'Do not enter a collapsed or confined space without stabilization and a safety line.',
                'Work in pairs and keep one responder outside the hazard area.',
                'Confirm how many people are involved before starting the search.',
            ],
        ],
        'other' => [
            'equipment' => [
                'First aid kit',
                'Flashlight',
                'Reflective vest',
                'Multi-tool',
            ],
            'safety' => [
                'Assess the scene from a distance before approaching.',
                'Request additional units if the situation is unclear.',
            ],
        ],
    ];

    /**
     * Guidance payload for one incident, ready for the mobile dispatch screen.
     *
     * @return array{
     *     type: string,
     *     label: string,
     *     equipment: array<int, string>,
     *     safety: array<int, string>,
     *     ai_notes: ?string,
     *     ai_provider: ?string,
     *     disclaimer: string
     * }
     */
    public function forIncident(EmergencyIncident $incident): array
    {
        $slug = $incident->incidentType?->slug ?? 'other';
        $kit = self::KITS[$slug] ?? self::KITS['other'];

        $safety = $kit['safety'];

        // Critical reports get one extra reminder at the top of the list.
        if ($incident->ai_urgency === EmergencyIncident::URGENCY_CRITICAL) {
            array_unshift($safety, 'Critical report: request backup before you engage.');
        }

        return [
            'type' => $slug,
            'label' => $incident->incidentType?->name ?? 'Incident',
            'equipment' => array_values(array_unique(array_merge(
                array_slice($kit['equipment'], 0, 3),
                self::COMMON_EQUIPMENT,
                array_slice($kit['equipment'], 3),
            ))),
            'safety' => $safety,
            'ai_notes' => filled($incident->ai_responder_notes)
                ? (string) $incident->ai_responder_notes
                : null,
            'ai_provider' => filled($incident->ai_provider)
                ? (string) $incident->ai_provider
                : null,
            'disclaimer' => self::ADVISORY,
        ];
    }
}
