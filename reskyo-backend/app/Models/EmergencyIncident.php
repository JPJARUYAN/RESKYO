<?php

namespace App\Models;

use App\Models\Concerns\HasCoordinates;
use App\Models\Concerns\RecordsIncidentUpdates;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class EmergencyIncident extends Model
{
    use HasCoordinates, HasFactory, RecordsIncidentUpdates;

    public const STATUS_PENDING_VERIFICATION = 'pending_verification';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_DISPATCHED = 'dispatched';

    public const STATUS_ONGOING = 'ongoing';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUS_DUPLICATE = 'duplicate';

    public const SOURCE_APP = 'app';

    public const SOURCE_RESPONDER_APP = 'responder_app';

    public const SOURCE_SMS = 'sms';

    public const SOURCE_ADMIN = 'admin';

    public const AI_QUEUED = 'queued';

    public const AI_COMPLETED = 'completed';

    public const AI_FAILED = 'failed';

    public const URGENCY_LOW = 'low';

    public const URGENCY_MODERATE = 'moderate';

    public const URGENCY_HIGH = 'high';

    public const URGENCY_CRITICAL = 'critical';

    protected $attributes = [
        'status' => self::STATUS_PENDING_VERIFICATION,
        'source' => self::SOURCE_APP,
    ];

    protected $fillable = [
        'client_reference',
        'reporter_id',
        'incident_type_id',
        'prone_area_id',
        'barangay_id',
        'description',
        'photo',
        'source',
        'source_reference',
        'latitude',
        'longitude',
        'status',
        'verified_by',
        'verified_at',
        'acknowledged_at',
        'acknowledged_by',
        'duplicate_of_id',
        'ai_status',
        'ai_category',
        'ai_confidence',
        'ai_urgency',
        'ai_extracted_location',
        'ai_summary',
        'ai_responder_notes',
        'ai_provider',
        'ai_error',
        'ai_assessed_at',
        'reported_at',
    ];

    protected $casts = [
        'reporter_id' => 'integer',
        'incident_type_id' => 'integer',
        'prone_area_id' => 'integer',
        'barangay_id' => 'integer',
        'verified_by' => 'integer',
        'latitude' => 'float',
        'longitude' => 'float',
        'verified_at' => 'datetime',
        'acknowledged_at' => 'datetime',
        'acknowledged_by' => 'integer',
        'duplicate_of_id' => 'integer',
        'ai_confidence' => 'float',
        'ai_assessed_at' => 'datetime',
        'reported_at' => 'datetime',
    ];

    /**
     * The spatial POINT column holds raw binary geometry and must never be
     * serialized to JSON/arrays (it is not valid UTF-8).
     */
    protected $hidden = [
        'location',
    ];

    protected static function booted(): void
    {
        // Keep the spatial POINT column in sync with the plain lat/lng columns,
        // which power the Haversine queries and the API responses.
        static::creating(function (EmergencyIncident $incident) {
            if (! is_null($incident->latitude) && ! is_null($incident->longitude)) {
                $incident->location = DB::raw(
                    sprintf("ST_GeomFromText('POINT(%s %s)')", $incident->longitude, $incident->latitude)
                );
            }
        });

        // An admin/reporter correction changes the coordinates, so the spatial
        // POINT must follow or the polygon and map queries go stale.
        static::updating(function (EmergencyIncident $incident) {
            if ($incident->isDirty(['latitude', 'longitude'])
                && ! is_null($incident->latitude)
                && ! is_null($incident->longitude)) {
                $incident->location = DB::raw(
                    sprintf("ST_GeomFromText('POINT(%s %s)')", $incident->longitude, $incident->latitude)
                );
            }
        });
    }

    public function incidentType(): BelongsTo
    {
        return $this->belongsTo(IncidentType::class);
    }

    public function proneArea(): BelongsTo
    {
        return $this->belongsTo(ProneArea::class);
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function acknowledger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    /**
     * The master incident this report was folded into (null when this report
     * is still its own incident).
     */
    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'duplicate_of_id');
    }

    /**
     * Reports that were merged into this incident.
     */
    public function duplicates(): HasMany
    {
        return $this->hasMany(self::class, 'duplicate_of_id');
    }

    public function dispatches(): HasMany
    {
        return $this->hasMany(Dispatch::class, 'incident_id');
    }

    public function incidentUpdates(): HasMany
    {
        return $this->hasMany(IncidentUpdate::class, 'incident_id');
    }

    public function agencySupports(): HasMany
    {
        return $this->hasMany(IncidentAgencySupport::class, 'incident_id');
    }

    /**
     * Human label for how the report reached the CDRRMO.
     */
    public function sourceLabel(): string
    {
        return match ($this->source) {
            self::SOURCE_SMS => 'SMS',
            self::SOURCE_RESPONDER_APP => 'Responder app',
            self::SOURCE_ADMIN => 'Admin entry',
            default => 'Mobile app',
        };
    }

    /**
     * Badge colour token used by the dashboard views.
     */
    public function sourceColor(): string
    {
        return match ($this->source) {
            self::SOURCE_SMS => 'amber',
            self::SOURCE_RESPONDER_APP => 'teal',
            self::SOURCE_ADMIN => 'purple',
            default => 'blue',
        };
    }

    public function hasAiAssessment(): bool
    {
        return $this->ai_status === self::AI_COMPLETED;
    }

    /**
     * Human-readable urgency rating produced by the AI Initial Assessment.
     */
    public function aiUrgencyLabel(): string
    {
        return match ($this->ai_urgency) {
            self::URGENCY_CRITICAL => 'Critical',
            self::URGENCY_HIGH => 'High',
            self::URGENCY_MODERATE => 'Moderate',
            self::URGENCY_LOW => 'Low',
            default => 'Not rated',
        };
    }

    public function aiUrgencyColor(): string
    {
        return match ($this->ai_urgency) {
            self::URGENCY_CRITICAL => 'red',
            self::URGENCY_HIGH => 'orange',
            self::URGENCY_MODERATE => 'amber',
            self::URGENCY_LOW => 'green',
            default => 'grey',
        };
    }

    /**
     * Friendly label for the AI classification slug.
     */
    public function aiCategoryLabel(): string
    {
        if (blank($this->ai_category)) {
            return 'Not classified';
        }

        if ($this->ai_category === $this->incidentType?->slug) {
            return $this->incidentType->name;
        }

        return match ($this->ai_category) {
            'vehicular-accident' => 'Vehicular Accident',
            'medical-emergency' => 'Medical Emergency',
            'rescue-operation' => 'Rescue Operation',
            'fire' => 'Fire',
            'other' => 'Other',
            default => str($this->ai_category)->replace('-', ' ')->title()->value(),
        };
    }
}
