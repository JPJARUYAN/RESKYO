<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dispatch extends Model
{
    use HasFactory;

    public const STATUS_ASSIGNED = 'assigned';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_DECLINED = 'declined';

    public const STATUS_EN_ROUTE = 'en_route';

    public const STATUS_ARRIVED_ON_SCENE = 'arrived_on_scene';

    public const STATUS_OPERATION_ONGOING = 'operation_ongoing';

    public const STATUS_INCIDENT_COMPLETED = 'incident_completed';

    protected $attributes = [
        'status' => self::STATUS_ASSIGNED,
    ];

    /**
     * All valid responder-facing dispatch statuses.
     *
     * @return array<int, string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_ASSIGNED,
            self::STATUS_ACCEPTED,
            self::STATUS_DECLINED,
            self::STATUS_EN_ROUTE,
            self::STATUS_ARRIVED_ON_SCENE,
            self::STATUS_OPERATION_ONGOING,
            self::STATUS_INCIDENT_COMPLETED,
        ];
    }

    /**
     * Legal responder-driven transitions (Phase 0 lifecycle). Terminal states
     * (declined, incident_completed) have no outgoing transitions; re-reporting
     * the current status is always allowed.
     *
     * @var array<string, array<int, string>>
     */
    public const TRANSITIONS = [
        self::STATUS_ASSIGNED => [self::STATUS_ACCEPTED, self::STATUS_DECLINED],
        self::STATUS_ACCEPTED => [self::STATUS_EN_ROUTE, self::STATUS_DECLINED],
        self::STATUS_EN_ROUTE => [self::STATUS_ARRIVED_ON_SCENE],
        self::STATUS_ARRIVED_ON_SCENE => [self::STATUS_OPERATION_ONGOING, self::STATUS_INCIDENT_COMPLETED],
        self::STATUS_OPERATION_ONGOING => [self::STATUS_INCIDENT_COMPLETED],
    ];

    public static function isAllowedTransition(string $from, string $to): bool
    {
        if ($from === $to) {
            return true;
        }

        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    public function canTransitionTo(string $status): bool
    {
        return self::isAllowedTransition($this->status, $status);
    }

    protected $fillable = [
        'incident_id',
        'volunteer_responder_id',
        'status',
        'assigned_at',
        'acknowledged_at',
        'completed_at',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
        'acknowledged_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function incident(): BelongsTo
    {
        return $this->belongsTo(EmergencyIncident::class);
    }

    public function volunteerResponder(): BelongsTo
    {
        return $this->belongsTo(VolunteerResponder::class);
    }

    public function narrativeReports(): HasMany
    {
        return $this->hasMany(NarrativeReport::class);
    }
}
