<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NarrativeReport extends Model
{
    protected $fillable = [
        'dispatch_id',
        'user_id',
        'file_path',
        'original_filename',
        'mime_type',
        'file_size',
    ];

    public function dispatch(): BelongsTo
    {
        return $this->belongsTo(Dispatch::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getFileSizeLabelAttribute(): string
    {
        if ($this->file_size === null) return '';
        if ($this->file_size < 1024) return $this->file_size . 'B';
        if ($this->file_size < 1024 * 1024) return round($this->file_size / 1024, 1) . 'KB';
        return round($this->file_size / (1024 * 1024), 1) . 'MB';
    }
}
