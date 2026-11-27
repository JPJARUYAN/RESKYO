<?php

namespace App\Jobs;

use App\Models\EmergencyIncident;
use App\Services\AiAssessmentService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Chapter II 2.5.1.4 — runs the AI Initial Assessment after a report is
 * stored so review of the dashboard is not blocked by the model call.
 */
class AssessIncident implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(public EmergencyIncident $incident) {}

    public function handle(AiAssessmentService $assessments): void
    {
        $assessments->assess($this->incident->fresh() ?? $this->incident);
    }
}
