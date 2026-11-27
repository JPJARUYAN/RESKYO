<?php

namespace App\Models;

use App\Models\Concerns\HasCoordinates;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class VolunteerResponder extends Model
{
    use HasCoordinates, HasFactory;

    public const AVAILABILITY_AVAILABLE = 'available';

    public const AVAILABILITY_CURRENTLY_RESPONDING = 'currently_responding';

    public const AVAILABILITY_UNAVAILABLE = 'unavailable';

    public const KIND_VOLUNTEER = 'volunteer';

    public const KIND_CDRRMO = 'cdrrmo';

    public static function kinds(): array
    {
        return [
            self::KIND_VOLUNTEER => 'Volunteer',
            self::KIND_CDRRMO => 'CDRRMO Responder',
        ];
    }

    public static function availabilityStatuses(): array
    {
        return [
            self::AVAILABILITY_AVAILABLE,
            self::AVAILABILITY_CURRENTLY_RESPONDING,
            self::AVAILABILITY_UNAVAILABLE,
        ];
    }

    public function getLatitudeColumn(): string
    {
        return 'current_latitude';
    }

    public function getLongitudeColumn(): string
    {
        return 'current_longitude';
    }

    protected $fillable = [
        'user_id',
        'responder_kind',
        'vehicle_id',
        'phone',
        'organization',
        'skills',
        'availability_status',
        'assigned_barangay_id',
        'current_latitude',
        'current_longitude',
        'is_approved',
        'approved_at',
    ];

    protected $casts = [
        'skills' => 'array',
        'current_latitude' => 'float',
        'current_longitude' => 'float',
        'is_approved' => 'boolean',
        'approved_at' => 'datetime',
    ];

    public function scopeApproved($query)
    {
        return $query->where('is_approved', true);
    }

    public function isCdrrmoKind(): bool
    {
        return $this->responder_kind === self::KIND_CDRRMO;
    }

    /**
     * Official responders are assigned by the CDRRMO and cannot decline.
     */
    public function isOfficial(): bool
    {
        return $this->isCdrrmoKind()
            || $this->user?->isOfficialResponder() === true;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignedBarangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class, 'assigned_barangay_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function dispatches(): HasMany
    {
        return $this->hasMany(Dispatch::class);
    }

    public function locationPings(): HasMany
    {
        return $this->hasMany(ResponderLocation::class)->latest('captured_at');
    }

    /**
     * Most recent location ping, exposed for the monitoring dashboard.
     */
    public function latestLocation(): HasOne
    {
        return $this->hasOne(ResponderLocation::class)->latestOfMany('captured_at');
    }
}
