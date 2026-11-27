<?php

namespace App\Support;

use App\Models\Dispatch;
use App\Models\EmergencyIncident;
use App\Models\VolunteerResponder;

/**
 * Single source of truth for the Phase 0 status vocabularies and their
 * presentation (label + color). Every badge, chip and timeline in the
 * dashboard renders through this catalog so the resident-facing and
 * responder-facing vocabularies never mix.
 */
class StatusCatalog
{
    /** Resident-facing incident vocabulary (emergency_incidents.status). */
    public const RESIDENT_STATUSES = [
        EmergencyIncident::STATUS_PENDING_VERIFICATION => ['label' => 'Pending Verification', 'color' => 'amber'],
        EmergencyIncident::STATUS_VERIFIED => ['label' => 'Verified', 'color' => 'amber'],
        EmergencyIncident::STATUS_DISPATCHED => ['label' => 'Dispatched', 'color' => 'blue'],
        EmergencyIncident::STATUS_ONGOING => ['label' => 'Ongoing', 'color' => 'teal'],
        EmergencyIncident::STATUS_RESOLVED => ['label' => 'Resolved', 'color' => 'green'],
        EmergencyIncident::STATUS_DUPLICATE => ['label' => 'Duplicate', 'color' => 'grey'],
    ];

    /** Responder-facing dispatch vocabulary (dispatches.status). */
    public const DISPATCH_STATUSES = [
        Dispatch::STATUS_ASSIGNED => ['label' => 'Assigned', 'color' => 'amber'],
        Dispatch::STATUS_ACCEPTED => ['label' => 'Accepted', 'color' => 'blue'],
        Dispatch::STATUS_DECLINED => ['label' => 'Declined', 'color' => 'grey'],
        Dispatch::STATUS_EN_ROUTE => ['label' => 'En Route', 'color' => 'purple'],
        Dispatch::STATUS_ARRIVED_ON_SCENE => ['label' => 'Arrived on Scene', 'color' => 'teal'],
        Dispatch::STATUS_OPERATION_ONGOING => ['label' => 'Operation Ongoing', 'color' => 'teal'],
        Dispatch::STATUS_INCIDENT_COMPLETED => ['label' => 'Incident Completed', 'color' => 'green'],
    ];

    /** Responder availability (volunteer_responders.availability_status). */
    public const AVAILABILITY_STATUSES = [
        VolunteerResponder::AVAILABILITY_AVAILABLE => ['label' => 'Available', 'color' => 'green'],
        VolunteerResponder::AVAILABILITY_CURRENTLY_RESPONDING => ['label' => 'Currently Responding', 'color' => 'amber'],
        VolunteerResponder::AVAILABILITY_UNAVAILABLE => ['label' => 'Unavailable', 'color' => 'grey'],
    ];

    /** Incident type chips (incident_types.slug). */
    public const INCIDENT_TYPE_CHIPS = [
        'vehicular-accident' => ['label' => 'Vehicular Accident', 'color' => 'orange'],
        'medical-emergency' => ['label' => 'Medical Emergency', 'color' => 'red'],
        'fire' => ['label' => 'Fire', 'color' => 'fire'],
        'rescue-operation' => ['label' => 'Rescue Operation', 'color' => 'blue'],
        'other' => ['label' => 'Other', 'color' => 'grey'],
    ];

    public static function resident(string $status): array
    {
        return self::RESIDENT_STATUSES[$status] ?? self::fallback($status);
    }

    public static function dispatch(string $status): array
    {
        return self::DISPATCH_STATUSES[$status] ?? self::fallback($status);
    }

    public static function availability(string $status): array
    {
        return self::AVAILABILITY_STATUSES[$status] ?? self::fallback($status);
    }

    public static function incidentType(string $slug): array
    {
        return self::INCIDENT_TYPE_CHIPS[$slug] ?? self::fallback($slug);
    }

    public static function account(bool $active): array
    {
        return $active
            ? ['label' => 'Active', 'color' => 'green']
            : ['label' => 'Inactive', 'color' => 'grey'];
    }

    protected static function fallback(string $value): array
    {
        return [
            'label' => ucfirst(str_replace('_', ' ', $value)),
            'color' => 'grey',
        ];
    }
}
