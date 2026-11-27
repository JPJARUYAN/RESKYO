<?php

namespace App\Services;

use App\Models\EmergencyIncident;
use App\Models\IncidentAgencySupport;
use App\Models\PartnerAgency;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Chapter II 2.10.2: Partner Agency Coordination.
 *
 * When an incident needs support from an external organization (BFP for fire,
 * PNP for accidents, Red Cross for medical, etc.) the CDRRMO dispatches a
 * geotagged support request by SMS instead of naming an individual responder.
 * Every attempt is stored on incident_agency_supports + notifications so the
 * dashboard can show whether the agency was actually reached.
 */
class AgencySupportService
{
    public function __construct(private NotificationService $notifications)
    {
    }

    public function request(
        EmergencyIncident $incident,
        PartnerAgency $agency,
        ?string $supportType = null,
        ?User $actor = null,
    ): IncidentAgencySupport {
        $support = $incident->agencySupports()->updateOrCreate(
            ['partner_agency_id' => $agency->id],
            [
                'support_type' => $supportType !== null && $supportType !== '' ? $supportType : null,
            ]
        );

        $message = $this->message($incident, $agency, $support->support_type);

        if (empty($agency->contact_phone)) {
            $support->forceFill([
                'notification_id' => null,
                'delivery_status' => 'failed',
                'delivery_error' => 'No contact phone number on file for this agency.',
                'notified_at' => null,
            ])->save();

            return $support;
        }

        $notification = $this->notifications->sendSms($agency->contact_phone, $message, [
            'type' => 'agency_support',
            'incident_id' => $incident->id,
            'partner_agency_id' => $agency->id,
            'support_type' => $support->support_type,
            'latitude' => (float) $incident->latitude,
            'longitude' => (float) $incident->longitude,
            'map_url' => $this->mapUrl($incident),
        ]);

        $sent = $notification->status === 'sent';

        $support->forceFill([
            'notification_id' => $notification->id,
            'delivery_status' => $sent ? 'sent' : 'failed',
            'delivery_error' => $sent ? null : ($notification->metadata['failure_reason'] ?? 'SMS delivery failed.'),
            'notified_at' => $sent ? now() : null,
        ])->save();

        return $support;
    }

    /**
     * Human-readable SMS including the incident type, barangay, description,
     * exact coordinates and a map link (geotagging requirement).
     */
    public function message(
        EmergencyIncident $incident,
        PartnerAgency $agency,
        ?string $supportType = null,
    ): string {
        $type = $incident->incidentType?->name ?? 'Emergency';
        $place = $incident->barangay?->name ?? 'Digos City';
        $need = $supportType ? Str::headline($supportType) : 'Assistance';

        return sprintf(
            '[RESKYO] %s requested from %s for %s at %s. %s Coordinates: %.5f, %.5f. Map: %s (Incident #%d).',
            $need,
            $agency->name,
            $type,
            $place,
            Str::limit((string) $incident->description, 120),
            (float) $incident->latitude,
            (float) $incident->longitude,
            $this->mapUrl($incident),
            $incident->id,
        );
    }

    public function mapUrl(EmergencyIncident $incident): string
    {
        return sprintf(
            'https://www.google.com/maps?q=%.6f,%.6f',
            (float) $incident->latitude,
            (float) $incident->longitude,
        );
    }

    /**
     * Agency types the paper associates with each incident type.
     *
     * @return array<int, string>
     */
    public function suggestedAgencyTypes(EmergencyIncident $incident): array
    {
        return match ($incident->incidentType?->slug) {
            'fire' => [PartnerAgency::TYPE_BFP, PartnerAgency::TYPE_BDRRMC],
            'vehicular-accident' => [PartnerAgency::TYPE_PNP, PartnerAgency::TYPE_RED_CROSS],
            'medical-emergency' => [PartnerAgency::TYPE_RED_CROSS, PartnerAgency::TYPE_BDRRMC],
            'rescue-operation' => [PartnerAgency::TYPE_BDRRMC, PartnerAgency::TYPE_BFP],
            default => [PartnerAgency::TYPE_BDRRMC],
        };
    }
}
