<?php

namespace App\Services;

use App\Jobs\AssessIncident;
use App\Models\Barangay;
use App\Models\EmergencyIncident;
use App\Models\IncidentType;
use App\Models\Resident;
use App\Models\User;
use App\Models\VolunteerResponder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Chapter II 2.5.1.16 — SMS Gateway and Offline Report Processing.
 *
 * When a user has no mobile data they can send a basic report by text. The
 * Android SMS gateway forwards each received message to the signed webhook in
 * [SmsInboundController]; this service normalizes it, plots the coordinates,
 * matches the sender to a registered account when possible, and creates a
 * normal pending-verification incident so the CDRRMO can review it exactly
 * like an in-app report.
 *
 * Two message shapes are accepted:
 *   RESKYO|fire|6.09300|125.17400|<client-uuid>|Fire near the market
 *   RESKYO FIRE 6.09300, 125.17400 Fire near the market
 *
 * The optional client UUID is the one the mobile app already generated for
 * its offline queue. Including it means the later app sync resolves to the
 * same incident instead of creating a duplicate.
 */
class InboundSmsService
{
    public function __construct(private NotificationService $notifications)
    {
    }

    /**
     * @return array{incident: EmergencyIncident, created: bool}
     */
    public function receive(array $payload): array
    {
        $message = $this->normalize($payload);

        if ($message['body'] === '') {
            throw ValidationException::withMessages([
                'body' => 'The SMS payload did not contain a message body.',
            ]);
        }

        $parsed = $this->parse($message['body']);

        if ($parsed['latitude'] === null || $parsed['longitude'] === null) {
            throw ValidationException::withMessages([
                'body' => 'The SMS report must include coordinates (latitude, longitude).',
            ]);
        }

        $latitude = $parsed['latitude'];
        $longitude = $parsed['longitude'];

        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            throw ValidationException::withMessages([
                'body' => 'The coordinates in the SMS report are outside the valid range.',
            ]);
        }

        $reference = $message['id'] ?: 'sms-'.sha1(
            $message['sender'].'|'.$message['body'].'|'.($message['received_at']?->format('YmdHi') ?? now()->format('YmdHi'))
        );

        // Gateway retries (and the app's later online sync) resolve to the
        // same incident instead of creating another report.
        $existing = EmergencyIncident::query()
            ->where('source_reference', $reference)
            ->when($parsed['client_reference'] !== null, fn ($query) => $query->orWhere('client_reference', $parsed['client_reference']))
            ->first();

        if ($existing) {
            return ['incident' => $existing, 'created' => false];
        }

        $type = $this->incidentType($parsed['type_token'], $parsed['description']);
        $reporter = $this->reporter($message['sender']);
        $barangay = $this->barangay($latitude, $longitude);

        $incident = EmergencyIncident::create([
            'client_reference' => $parsed['client_reference'],
            'reporter_id' => $reporter->id,
            'incident_type_id' => $type->id,
            'prone_area_id' => ProneAreaService::resolveFor($latitude, $longitude, $type->id)?->id,
            'barangay_id' => $barangay?->id,
            'description' => $parsed['description'],
            'source' => EmergencyIncident::SOURCE_SMS,
            'source_reference' => $reference,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'reported_at' => $message['received_at'] ?? now(),
        ]);

        $incident->recordUpdate(
            'report_submitted',
            sprintf('Incident report received via SMS from %s (gateway message %s).', $message['sender'] ?: 'unknown sender', $reference),
            $reporter
        );

        AssessIncident::dispatch($incident);

        $this->notifications->recordInboundSms($message['sender'], $message['body'], [
            'type' => 'inbound_report',
            'incident_id' => $incident->id,
            'gateway_message_id' => $reference,
            'latitude' => $latitude,
            'longitude' => $longitude,
        ]);

        return ['incident' => $incident->load(['incidentType', 'barangay', 'reporter']), 'created' => true];
    }

    /**
     * Accept the payload shapes used by sms-gate.app, Twilio-style webhooks
     * and simple form posts.
     *
     * @return array{id: ?string, sender: string, body: string, received_at: ?Carbon}
     */
    public function normalize(array $payload): array
    {
        $nested = $payload['message'] ?? $payload['data'] ?? null;
        $source = is_array($nested) ? $nested : $payload;

        $body = $source['body']
            ?? $source['message']
            ?? $source['text']
            ?? $source['content']
            ?? (is_string($nested) ? $nested : '');

        $sender = $source['sender']
            ?? $source['from']
            ?? $source['phoneNumber']
            ?? $source['phone']
            ?? $source['address']
            ?? '';

        $id = $source['id']
            ?? $source['messageId']
            ?? $source['message_id']
            ?? $source['uuid']
            ?? null;

        $received = $source['receivedAt']
            ?? $source['received_at']
            ?? $source['createdAt']
            ?? $source['created_at']
            ?? null;

        return [
            'id' => $id !== null ? (string) $id : null,
            'sender' => trim((string) $sender),
            'body' => trim((string) $body),
            'received_at' => filled($received) ? Carbon::parse($received) : null,
        ];
    }

    /**
     * @return array{type_token: ?string, latitude: ?float, longitude: ?float, client_reference: ?string, description: string}
     */
    public function parse(string $body): array
    {
        $raw = trim(preg_replace('/\s+/', ' ', $body) ?? $body);
        $withoutPrefix = preg_replace('/^RESKYO\b/i', '', $raw) ?? $raw;
        $withoutPrefix = trim(ltrim(trim($withoutPrefix), '|:'));
        $typeToken = null;
        $clientReference = null;
        $description = $withoutPrefix !== '' ? $withoutPrefix : $raw;
        $latitude = null;
        $longitude = null;

        // Structured form: type|lat|lng|[client-uuid|]description
        $parts = array_map('trim', explode('|', $withoutPrefix));

        if (count($parts) >= 3 && is_numeric($parts[1]) && is_numeric($parts[2])) {
            $typeToken = $parts[0];
            $latitude = (float) $parts[1];
            $longitude = (float) $parts[2];
            $rest = array_slice($parts, 3);

            if (count($rest) > 1 && Str::isUuid($rest[0])) {
                $clientReference = $rest[0];
                $rest = array_slice($rest, 1);
            }

            $description = trim(implode('|', $rest));
        }

        // Human form (or a structured message without coordinates): pull the
        // first "lat, lng" pair out of the text.
        if ($latitude === null || $longitude === null) {
            if (preg_match('/(-?\d{1,3}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)/', $raw, $matches)) {
                $latitude = (float) $matches[1];
                $longitude = (float) $matches[2];
            }
        }

        if ($typeToken === null || $typeToken === '') {
            $typeToken = $this->detectTypeToken($raw);
        }

        if ($description === '') {
            $description = $raw !== '' ? $raw : 'Emergency report received via SMS.';
        }

        if (Str::isUuid($description)) {
            $description = 'Emergency report received via SMS.';
        }

        return [
            'type_token' => $typeToken,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'client_reference' => $clientReference,
            'description' => Str::limit($description, 1000),
        ];
    }

    private function detectTypeToken(string $text): ?string
    {
        $haystack = Str::lower($text);

        foreach ([
            'vehicular-accident' => ['accident', 'vehicular', 'collision', 'crash'],
            'medical-emergency' => ['medical', 'injury', 'injured', 'heart', 'ambulance', 'sick'],
            'fire' => ['fire', 'burning', 'smoke', 'blaze'],
            'rescue-operation' => ['rescue', 'trapped', 'drowning', 'stranded'],
        ] as $slug => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($haystack, $keyword)) {
                    return $slug;
                }
            }
        }

        return null;
    }

    private function incidentType(?string $token, string $description): IncidentType
    {
        if (filled($token)) {
            $needle = Str::of($token)->trim()->lower()->replace(['_', ' '], '-')->value();

            $type = IncidentType::query()
                ->whereRaw('LOWER(slug) = ?', [$needle])
                ->orWhereRaw('LOWER(name) = ?', [Str::lower(trim($token))])
                ->first();

            if ($type) {
                return $type;
            }
        }

        $detected = $this->detectTypeToken($description);

        return IncidentType::query()->where('slug', $detected ?? 'other')->first()
            ?? IncidentType::query()->orderBy('id')->first()
            ?? throw ValidationException::withMessages([
                'incident_type' => 'No incident types are configured on the server.',
            ]);
    }

    /**
     * Match the sender to an existing resident/volunteer profile so their SMS
     * report also appears in their own tracking screen. Numbers that do not
     * belong to an account are attached to a dedicated "SMS Reporter" user.
     */
    private function reporter(string $sender): User
    {
        $variants = $this->phoneVariants($sender);

        if ($variants !== []) {
            $resident = Resident::query()->whereIn('phone', $variants)->first();
            if ($resident?->user) {
                return $resident->user;
            }

            $volunteer = VolunteerResponder::query()->whereIn('phone', $variants)->first();
            if ($volunteer?->user) {
                return $volunteer->user;
            }
        }

        $user = User::firstOrCreate(
            ['email' => 'sms-reports@reskyo.local'],
            [
                'name' => 'SMS Reporter',
                'password' => Str::random(40),
                'role' => User::ROLE_RESIDENT,
            ]
        );

        Resident::firstOrCreate(
            ['user_id' => $user->id],
            ['phone' => $sender !== '' ? $sender : 'unknown']
        );

        return $user;
    }

    /**
     * @return array<int, string>
     */
    private function phoneVariants(string $phone): array
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        $variants = array_values(array_filter([trim($phone), $digits]));

        if (str_starts_with($digits, '63')) {
            $variants[] = '0'.substr($digits, 2);
            $variants[] = substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $variants[] = '63'.substr($digits, 1);
            $variants[] = '+63'.substr($digits, 1);
        } elseif (strlen($digits) === 10 && str_starts_with($digits, '9')) {
            $variants[] = '0'.$digits;
            $variants[] = '63'.$digits;
            $variants[] = '+63'.$digits;
        }

        return array_values(array_unique($variants));
    }

    private function barangay(float $latitude, float $longitude): ?Barangay
    {
        $barangays = Barangay::query()->get();

        foreach ($barangays as $barangay) {
            if ($barangay->contains($latitude, $longitude)) {
                return $barangay;
            }
        }

        return $barangays
            ->filter(fn (Barangay $barangay) => $barangay->latitude !== null && $barangay->longitude !== null)
            ->sortBy(fn (Barangay $barangay) => $this->distanceKm($latitude, $longitude, $barangay->latitude, $barangay->longitude))
            ->first();
    }

    private function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earth = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $earth * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
