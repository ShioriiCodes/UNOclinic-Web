<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'contact_number',
        'password',
        'role_id',
        'status',
        'created_by',
    ];

    /* ------------------------------------------------------------------
     |  Status constants
     |
     |  Only `active` users may sign in and interact with the app.
     |  `suspended` — admin-initiated, temporary (reversible).
     |  `archived`  — soft off-boarded; kept for audit trails but blocked.
     | ------------------------------------------------------------------ */
    public const STATUS_ACTIVE    = 'active';
    public const STATUS_SUSPENDED = 'suspended';
    public const STATUS_ARCHIVED  = 'archived';

    public const STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_SUSPENDED,
        self::STATUS_ARCHIVED,
    ];

    public const STATUS_LABELS = [
        self::STATUS_ACTIVE    => 'Active',
        self::STATUS_SUSPENDED => 'Suspended',
        self::STATUS_ARCHIVED  => 'Archived',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /* ------------------------------------------------------------------
     |  Relationships
     | ------------------------------------------------------------------ */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function clientProfile(): HasOne
    {
        return $this->hasOne(ClientProfile::class);
    }

    public function patient(): HasOne
    {
        return $this->hasOne(Patient::class);
    }

    /** Visits this user attended as clinic staff (attended_by FK). */
    public function attendedVisits(): HasMany
    {
        return $this->hasMany(ClinicVisit::class, 'attended_by');
    }

    /** Service requests submitted by this user (as the requester). */
    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class, 'user_id');
    }

    /** Service requests this user is processing / has processed (handled_by FK). */
    public function handledServiceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class, 'handled_by');
    }

    /** Personal dashboard notifications. */
    public function systemNotifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id');
    }

    /** The admin who provisioned this account (nullable). */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Accounts provisioned by this user. */
    public function createdUsers(): HasMany
    {
        return $this->hasMany(User::class, 'created_by');
    }

    /* ------------------------------------------------------------------
     |  Role helpers
     | ------------------------------------------------------------------ */
    public function hasRole(string $name): bool
    {
        return optional($this->role)->name === $name;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::ADMIN);
    }

    public function isStaff(): bool
    {
        return $this->hasRole(Role::STAFF);
    }

    public function isClient(): bool
    {
        return $this->hasRole(Role::CLIENT);
    }

    /* ------------------------------------------------------------------
     |  Status helpers
     | ------------------------------------------------------------------ */
    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isSuspended(): bool
    {
        return $this->status === self::STATUS_SUSPENDED;
    }

    public function isArchived(): bool
    {
        return $this->status === self::STATUS_ARCHIVED;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst((string) $this->status);
    }

    /* ------------------------------------------------------------------
     |  Query scopes (for admin user list)
     | ------------------------------------------------------------------ */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') return $query;

        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $term) . '%';
        return $query->where(function (Builder $q) use ($like) {
            $q->where('name', 'like', $like)
              ->orWhere('email', 'like', $like)
              ->orWhere('contact_number', 'like', $like);
        });
    }

    public function scopeOfRole(Builder $query, ?string $roleName): Builder
    {
        if (! $roleName) return $query;

        return $query->whereHas('role', fn (Builder $q) => $q->where('name', $roleName));
    }

    public function scopeOfStatus(Builder $query, ?string $status): Builder
    {
        return $status && in_array($status, self::STATUSES, true)
            ? $query->where('status', $status)
            : $query;
    }

    /**
     * Filter by "does this client user have a linked patient record?"
     * Only meaningful for client-role users; no-op otherwise.
     */
    public function scopePatientLinked(Builder $query, ?string $flag): Builder
    {
        if ($flag === 'linked')   return $query->whereHas('patient');
        if ($flag === 'unlinked') return $query->whereDoesntHave('patient');
        return $query;
    }
}
