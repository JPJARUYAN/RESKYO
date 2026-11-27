<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_RESIDENT = 'resident';

    public const ROLE_VOLUNTEER_RESPONDER = 'volunteer_responder';

    public const ROLE_CDRRMO = 'cdrrmo_personnel';

    /**
     * CDRRMO's own field responders. They use the same responder app shell and
     * dispatch pipeline as volunteers, but assignments are directives they
     * cannot decline (Chapter II 2.5.1).
     */
    public const ROLE_CDRRMO_RESPONDER = 'cdrrmo_responder';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function resident(): HasOne
    {
        return $this->hasOne(Resident::class);
    }

    public function volunteerResponder(): HasOne
    {
        return $this->hasOne(VolunteerResponder::class);
    }

    public function reportedIncidents(): HasMany
    {
        return $this->hasMany(EmergencyIncident::class, 'reporter_id');
    }

    public function verifiedIncidents(): HasMany
    {
        return $this->hasMany(EmergencyIncident::class, 'verified_by');
    }

    public function incidentUpdates(): HasMany
    {
        return $this->hasMany(IncidentUpdate::class, 'actor_user_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'generated_by');
    }

    public function isResident(): bool
    {
        return $this->role === self::ROLE_RESIDENT;
    }

    public function isVolunteerResponder(): bool
    {
        return $this->role === self::ROLE_VOLUNTEER_RESPONDER;
    }

    public function isCdrrmoResponder(): bool
    {
        return $this->role === self::ROLE_CDRRMO_RESPONDER;
    }

    /**
     * Any account that uses the responder app shell (volunteer or official).
     */
    public function isResponder(): bool
    {
        return $this->isVolunteerResponder() || $this->isCdrrmoResponder();
    }

    /**
     * CDRRMO field personnel. Their dispatches are assigned, not offered.
     */
    public function isOfficialResponder(): bool
    {
        return $this->isCdrrmoResponder();
    }

    public function isCdrrmoPersonnel(): bool
    {
        return $this->role === self::ROLE_CDRRMO;
    }
}
