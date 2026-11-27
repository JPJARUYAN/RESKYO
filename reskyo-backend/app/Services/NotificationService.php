<?php

namespace App\Services;

use App\Models\Notification as ReskyoNotification;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Twilio\Rest\Client as TwilioClient;

/**
 * Central outbound notification gateway. Records every delivery attempt in the
 * notifications table (status: queued -> sent | failed) and hands off to the
 * real provider adapters (FCM push via kreait/laravel-firebase, SMS via Twilio
 * or the sms-gate.app Android gateway).
 */
class NotificationService
{
    public const SMS_PROVIDER_TWILIO = 'twilio';

    public const SMS_PROVIDER_GATEWAY = 'sms_gateway';

    /**
     * Send a push notification to a user's registered devices via FCM.
     */
    public function sendPush(User $user, string $title, string $body, array $metadata = [], ?string $deviceToken = null): ReskyoNotification
    {
        $notification = $this->persist(ReskyoNotification::CHANNEL_PUSH, $user, $title, $body, $metadata);

        $token = $deviceToken ?? $user->deviceTokens()->latest('id')->value('token');

        if (empty($token)) {
            return $this->markFailed($notification, 'no device token registered');
        }

        try {
            $this->pushViaFcm($token, $title, $body, $metadata);

            return $this->markSent($notification);
        } catch (\Throwable $e) {
            return $this->markFailed($notification, $e->getMessage());
        }
    }

    /**
     * Send an SMS through the first configured provider.
     *
     * Chapter II 2.5.1.10 / 2.5.1.16: SMS is the additional delivery channel
     * when mobile data is unavailable. Twilio is used when configured; the
     * sms-gate.app Android gateway is the zero-cost fallback used by this
     * deployment. The chosen provider and its message id are stored in the
     * notification metadata so delivery is auditable.
     */
    public function sendSms(string $phone, string $message, array $metadata = []): ReskyoNotification
    {
        $notification = $this->persist(ReskyoNotification::CHANNEL_SMS, null, 'SMS', $message, $metadata + ['phone' => $phone]);

        return $this->deliverSms($notification);
    }

    /**
     * Attempt one SMS delivery and record the outcome. Each call increments the
     * attempt counter so the retry job knows when the limit is reached.
     */
    public function deliverSms(ReskyoNotification $notification): ReskyoNotification
    {
        $phone = $notification->metadata['phone'] ?? null;
        $message = $notification->body;

        $notification->attempts = ($notification->attempts ?? 0) + 1;
        $notification->save();

        if (blank($phone)) {
            return $this->markSmsFailed($notification, 'SMS notification has no phone number', permanent: true);
        }

        $provider = $this->smsProvider();

        if ($provider === null) {
            return $this->markSmsFailed(
                $notification,
                'No SMS provider configured (set TWILIO_SID/TWILIO_TOKEN/TWILIO_FROM or SMS_GATEWAY_ENABLED=true with credentials)',
                permanent: true
            );
        }

        $notification->update([
            'metadata' => array_merge($notification->metadata ?? [], ['provider' => $provider]),
        ]);

        try {
            $result = $provider === self::SMS_PROVIDER_TWILIO
                ? $this->sendViaTwilio($phone, $message)
                : $this->sendViaSmsGateway($phone, $message);

            $notification->update([
                'metadata' => array_merge($notification->metadata ?? [], array_filter($result, fn ($value) => $value !== null)),
                'last_error' => null,
                'next_retry_at' => null,
                'dead_lettered_at' => null,
            ]);

            return $this->markSent($notification);
        } catch (\Throwable $e) {
            return $this->markSmsFailed($notification, $e->getMessage());
        }
    }

    /**
     * Retry a failed SMS if it is still inside the retry window.
     */
    public function retrySms(ReskyoNotification $notification): ReskyoNotification
    {
        if ($notification->channel !== ReskyoNotification::CHANNEL_SMS
            || $notification->status !== ReskyoNotification::STATUS_FAILED
            || $notification->isDeadLettered()) {
            return $notification;
        }

        return $this->deliverSms($notification);
    }

    /**
     * Deliver every failed SMS whose backoff has elapsed.
     *
     * @return array{retried: int, sent: int, dead_lettered: int}
     */
    public function retryDueSms(): array
    {
        $stats = ['retried' => 0, 'sent' => 0, 'dead_lettered' => 0];

        ReskyoNotification::query()
            ->awaitingSmsRetry()
            ->orderBy('next_retry_at')
            ->limit(100)
            ->get()
            ->each(function (ReskyoNotification $notification) use (&$stats) {
                $result = $this->retrySms($notification);
                $stats['retried']++;

                if ($result->status === ReskyoNotification::STATUS_SENT) {
                    $stats['sent']++;
                } elseif ($result->isDeadLettered()) {
                    $stats['dead_lettered']++;
                }
            });

        return $stats;
    }

    /**
     * Exponential backoff before the next SMS attempt (1, 5, then 15 minutes).
     */
    public function smsRetryDelaySeconds(int $attempts): int
    {
        return match (true) {
            $attempts <= 1 => 60,
            $attempts === 2 => 300,
            default => 900,
        };
    }

    /**
     * Mark an SMS failure. Transient errors are retried until the attempt limit,
     * after which the row is dead-lettered and surfaced for manual follow-up.
     */
    protected function markSmsFailed(ReskyoNotification $notification, string $reason, bool $permanent = false): ReskyoNotification
    {
        $attempts = (int) ($notification->attempts ?? 1);
        $exhausted = $attempts >= ReskyoNotification::MAX_SMS_ATTEMPTS;

        $attributes = [
            'status' => ReskyoNotification::STATUS_FAILED,
            'last_error' => $reason,
            'metadata' => array_merge($notification->metadata ?? [], ['failure_reason' => $reason]),
        ];

        if ($permanent || $exhausted) {
            $attributes['dead_lettered_at'] = now();
            $attributes['next_retry_at'] = null;
        } else {
            $attributes['next_retry_at'] = now()->addSeconds($this->smsRetryDelaySeconds($attempts));
        }

        $notification->update($attributes);

        Log::warning('SMS delivery failed', [
            'notification_id' => $notification->id,
            'attempts' => $attempts,
            'dead_lettered' => $notification->isDeadLettered(),
            'reason' => $reason,
        ]);

        return $notification;
    }

    /**
     * Record an inbound SMS so the notification log shows both directions.
     */
    public function recordInboundSms(string $phone, string $message, array $metadata = []): ReskyoNotification
    {
        return ReskyoNotification::create([
            'user_id' => null,
            'channel' => ReskyoNotification::CHANNEL_SMS,
            'title' => 'Inbound SMS report',
            'body' => $message,
            'status' => 'received',
            'metadata' => $metadata + [
                'phone' => $phone,
                'direction' => 'inbound',
            ],
            'sent_at' => now(),
        ]);
    }

    /**
     * Which SMS adapter is usable right now, if any.
     */
    public function smsProvider(): ?string
    {
        $twilio = config('services.twilio');

        if (! empty($twilio['sid']) && ! empty($twilio['token']) && ! empty($twilio['from'])) {
            return self::SMS_PROVIDER_TWILIO;
        }

        $gateway = config('services.sms_gateway');

        if (($gateway['enabled'] ?? false) && ! empty($gateway['username']) && ! empty($gateway['password'])) {
            return self::SMS_PROVIDER_GATEWAY;
        }

        return null;
    }

    protected function persist(string $channel, ?User $user, string $title, string $body, array $metadata): ReskyoNotification
    {
        return ReskyoNotification::create([
            'user_id' => $user?->id,
            'channel' => $channel,
            'title' => $title,
            'body' => $body,
            'status' => 'queued',
            'metadata' => $metadata,
        ]);
    }

    protected function markSent(ReskyoNotification $notification): ReskyoNotification
    {
        $notification->update(['status' => 'sent', 'sent_at' => now()]);

        return $notification;
    }

    protected function markFailed(ReskyoNotification $notification, string $reason): ReskyoNotification
    {
        $notification->update([
            'status' => 'failed',
            'metadata' => array_merge($notification->metadata ?? [], ['failure_reason' => $reason]),
        ]);
        Log::warning('Notification delivery failed', [
            'notification_id' => $notification->id,
            'reason' => $reason,
        ]);

        return $notification;
    }

    /**
     * FCM adapter - wraps kreait/laravel-firebase.
     */
    protected function pushViaFcm(string $token, string $title, string $body, array $data): void
    {
        $credentials = config('firebase.projects.app.credentials');

        if (empty($credentials)) {
            throw new \RuntimeException('FCM not configured (firebase.projects.app.credentials not set)');
        }

        $message = CloudMessage::withTarget('token', $token)
            ->withNotification(Notification::create($title, $body))
            ->withData($data)
            ->withHighestPossiblePriority();

        app('firebase.messaging')->send($message);
    }

    /**
     * Twilio adapter - sends via the Twilio REST API.
     *
     * @return array{provider_message_id?: string|null, provider_state?: string|null}
     */
    protected function sendViaTwilio(string $phone, string $message): array
    {
        $client = new TwilioClient(
            config('services.twilio.sid'),
            config('services.twilio.token'),
        );

        $result = $client->messages->create($phone, [
            'from' => config('services.twilio.from'),
            'body' => $message,
        ]);

        return [
            'provider_message_id' => $result->sid ?? null,
            'provider_state' => $result->status ?? null,
        ];
    }

    /**
     * sms-gate.app cloud adapter (the Android phone with the SIM is the modem).
     *
     * @return array{provider_message_id?: string|null, provider_state?: string|null}
     */
    protected function sendViaSmsGateway(string $phone, string $message): array
    {
        $gateway = config('services.sms_gateway');

        if (empty($gateway['username']) || empty($gateway['password'])) {
            throw new \RuntimeException('SMS gateway credentials not configured (set SMS_GATEWAY_USERNAME and SMS_GATEWAY_PASSWORD)');
        }

        $payload = [
            'message' => $message,
            'phoneNumbers' => [$this->normalizePhone($phone)],
        ];

        $response = Http::withBasicAuth($gateway['username'], $gateway['password'])
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->post($gateway['url'], $payload);

        if ($response->failed()) {
            throw new \RuntimeException(sprintf(
                'SMS gateway returned HTTP %d: %s',
                $response->status(),
                Str::limit(trim($response->body()), 240) ?: 'no response body'
            ));
        }

        $data = $response->json();

        // Newer gateway versions return a list; older ones return one object.
        if (is_array($data) && array_is_list($data)) {
            $data = $data[0] ?? [];
        }

        return [
            'provider_message_id' => is_array($data) ? ($data['id'] ?? null) : null,
            'provider_state' => is_array($data) ? ($data['state'] ?? null) : null,
        ];
    }

    /**
     * Convert a Philippine number to the E.164 format the gateway expects.
     */
    public function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($digits === '') {
            return $phone;
        }

        if (str_starts_with($digits, '63')) {
            return '+'.$digits;
        }

        if (str_starts_with($digits, '0')) {
            return '+63'.substr($digits, 1);
        }

        if (strlen($digits) === 10 && str_starts_with($digits, '9')) {
            return '+63'.$digits;
        }

        return '+'.$digits;
    }
}
