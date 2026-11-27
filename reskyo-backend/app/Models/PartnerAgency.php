<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PartnerAgency extends Model
{
    use HasFactory;

    public const TYPE_BDRRMC = 'bdrrmc';

    public const TYPE_RED_CROSS = 'red_cross';

    public const TYPE_BFP = 'bfp';

    public const TYPE_PNP = 'pnp';

    public const TYPE_PRIVATE = 'private';

    public const TYPE_OTHER = 'other';

    protected $fillable = [
        'name',
        'type',
        'contact_name',
        'contact_phone',
        'contact_email',
        'address',
    ];

    public function incidentSupports(): HasMany
    {
        return $this->hasMany(IncidentAgencySupport::class);
    }
}
