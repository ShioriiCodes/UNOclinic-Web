<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ServiceRequest
 *
 * Client-initiated request for a clinic service (Health Clearance,
 * Medical Certificate, Consultation, Clinic Inquiry). Submitting a
 * request NEVER produces an official clinic record directly — admin
 * and staff explicitly process/convert the request through existing
 * modules (Clinic Visits, Health Certificates, Referrals).
 *
 * Requester is linked through `user_id`. If the user's account is
 * linked to a patient record, `patient_id` is captured too so the
 * admin/staff processor doesn't have to look it up by hand.
 */
class ServiceRequest extends Model
{
    /* ------------------------------------------------------------------
     |  Request types
     | ------------------------------------------------------------------ */
    public const TYPE_HEALTH_CLEARANCE    = 'health_clearance';
    public const TYPE_MEDICAL_CERTIFICATE = 'medical_certificate';
    public const TYPE_CONSULTATION        = 'consultation';
    public const TYPE_CLINIC_INQUIRY      = 'clinic_inquiry';

    public const TYPES = [
        self::TYPE_HEALTH_CLEARANCE,
        self::TYPE_MEDICAL_CERTIFICATE,
        self::TYPE_CONSULTATION,
        self::TYPE_CLINIC_INQUIRY,
    ];

    public const TYPE_LABELS = [
        self::TYPE_HEALTH_CLEARANCE    => 'Health Clearance',
        self::TYPE_MEDICAL_CERTIFICATE => 'Medical Certificate',
        self::TYPE_CONSULTATION        => 'Consultation',
        self::TYPE_CLINIC_INQUIRY      => 'Clinic Inquiry',
    ];

    /* ------------------------------------------------------------------
     |  Statuses
     | ------------------------------------------------------------------ */
    public const STATUS_PENDING      = 'pending';
    public const STATUS_UNDER_REVIEW = 'under_review';
    public const STATUS_APPROVED     = 'approved';
    public const STATUS_REJECTED     = 'rejected';
    public const STATUS_IN_PROGRESS  = 'in_progress';
    public const STATUS_COMPLETED    = 'completed';
    public const STATUS_RELEASED     = 'released';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_UNDER_REVIEW,
        self::STATUS_APPROVED,
        self::STATUS_REJECTED,
        self::STATUS_IN_PROGRESS,
        self::STATUS_COMPLETED,
        self::STATUS_RELEASED,
    ];

    public const STATUS_LABELS = [
        self::STATUS_PENDING      => 'Pending',
        self::STATUS_UNDER_REVIEW => 'Under review',
        self::STATUS_APPROVED     => 'Approved',
        self::STATUS_REJECTED     => 'Rejected',
        self::STATUS_IN_PROGRESS  => 'In progress',
        self::STATUS_COMPLETED    => 'Completed',
        self::STATUS_RELEASED     => 'Released',
    ];

    /** Terminal states — further transitions are blocked. */
    public const TERMINAL_STATUSES = [
        self::STATUS_REJECTED,
        self::STATUS_COMPLETED,
        self::STATUS_RELEASED,
    ];

    protected $fillable = [
        'user_id',
        'patient_id',
        'request_type',
        'subject',
        'purpose',
        'message',
        'related_event_date',
        'preferred_date',
        'status',
        'admin_remarks',
        'handled_by',
        'handled_at',
    ];

    protected $casts = [
        'related_event_date' => 'date',
        'preferred_date'     => 'date',
        'handled_at'         => 'datetime',
    ];

    /* ------------------------------------------------------------------
     |  Relationships
     | ------------------------------------------------------------------ */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /** Admin/staff user who is processing / processed this request. */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /* ------------------------------------------------------------------
     |  Accessors
     | ------------------------------------------------------------------ */
    public function getRequestTypeLabelAttribute(): string
    {
        return self::TYPE_LABELS[$this->request_type]
            ?? ucwords(str_replace('_', ' ', (string) $this->request_type));
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status]
            ?? ucwords(str_replace('_', ' ', (string) $this->status));
    }

    /* ------------------------------------------------------------------
     |  Business helpers
     | ------------------------------------------------------------------ */

    /** True when the request is still actionable (not terminal). */
    public function isOpen(): bool
    {
        return ! in_array($this->status, self::TERMINAL_STATUSES, true);
    }

    /** This request can be converted into a clinic visit (consultation flow). */
    public function canConvertToVisit(): bool
    {
        return $this->isOpen()
            && $this->request_type === self::TYPE_CONSULTATION;
    }

    /** This request can be converted into a health certificate. */
    public function canConvertToCertificate(): bool
    {
        return $this->isOpen()
            && in_array($this->request_type, [
                self::TYPE_HEALTH_CLEARANCE,
                self::TYPE_MEDICAL_CERTIFICATE,
            ], true);
    }

    /**
     * Ownership check used by the client self-view / store. A request
     * belongs to a user when `user_id` matches. We do NOT fall back to
     * patient linkage — the requester is authoritative for authorization.
     */
    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && (int) $this->user_id === (int) $user->id;
    }

    /* ------------------------------------------------------------------
     |  Query scopes
     | ------------------------------------------------------------------ */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $term) . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('subject', 'like', $like)
              ->orWhere('purpose', 'like', $like)
              ->orWhere('message', 'like', $like)
              ->orWhere('admin_remarks', 'like', $like)
              ->orWhereHas('user', function (Builder $u) use ($like) {
                  $u->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like);
              })
              ->orWhereHas('patient', function (Builder $p) use ($like) {
                  $p->where('first_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhere('student_or_employee_id', 'like', $like);
              });
        });
    }

    public function scopeOfType(Builder $query, ?string $type): Builder
    {
        return $type && in_array($type, self::TYPES, true)
            ? $query->where('request_type', $type)
            : $query;
    }

    public function scopeOfStatus(Builder $query, ?string $status): Builder
    {
        return $status && in_array($status, self::STATUSES, true)
            ? $query->where('status', $status)
            : $query;
    }

    public function scopeForUser(Builder $query, int|string|null $userId): Builder
    {
        return $userId
            ? $query->where('user_id', $userId)
            : $query;
    }

    public function scopeOnDate(Builder $query, ?string $date): Builder
    {
        return $date
            ? $query->whereDate('created_at', $date)
            : $query;
    }
}
