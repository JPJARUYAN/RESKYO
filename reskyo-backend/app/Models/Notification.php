<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    use HasFactory;

    public const CHANNEL_SMS = 'sms';

    public const CHANNEL_PUSH = 'push';

    public const STATUS_QUEUED = 'queued';

    public const STATUS_SENT = 'sent';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_FAILED = 'failed';

    public const STATUS_DEAD_LETTER = 'dead_letter';

    /**
     * How often a failed SMS is retried before it is dead-lettered.
     */
    public const MAX_SMS_ATTEMPTS = 3;

    protected $fillable = [
        'user_id',
        'channel',
        'title',
        'body',
        'status',
        'attempts',
        'last_error',
        'next_retry_at',
        'dead_lettered_at',
        'metadata',
        'sent_at',
    ];

    protected $casts = [
        'attempts' => 'integer',
        'metadata' => 'array',
        'sent_at' => 'datetime',
        'next_retry_at' => 'datetime',
        'dead_lettered_at' => 'datetime',
    ];

    /**
     * Failed SMS deliveries that are still inside the retry window.
     */
    public function scopeAwaitingSmsRetry($query)
    {
        return $query
            ->where('channel', self::CHANNEL_SMS)
            ->where('status', self::STATUS_FAILED)
            ->whereNull('dead_lettered_at')
            ->whereNotNull('next_retry_at')
            ->where('next_retry_at', '<=', now());
    }

    public function isDeadLettered(): bool
    {
        return $this->dead_lettered_at !== null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
