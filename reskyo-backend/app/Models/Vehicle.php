<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'plate_number',
        'organization',
        'capacity',
        'assigned_barangay_id',
    ];

    protected $casts = [
        'capacity' => 'integer',
    ];

    public function responders(): HasMany
    {
        return $this->hasMany(VolunteerResponder::class);
    }

    public function assignedBarangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class, 'assigned_barangay_id');
    }

    public function displayName(): string
    {
        return $this->plate_number
            ? $this->name.' ('.$this->plate_number.')'
            : $this->name;
    }
}
