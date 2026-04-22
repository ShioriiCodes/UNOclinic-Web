<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Referral
 *
 * Maps to the PSU Quezon Campus "IT Referral for Further Medical
 * Management" paper form. Identity + vitals + consultation details
 * live on the linked Patient / ClinicVisit records — this model only
 * stores referral-specific fields (who it was referred to, reason,
 * follow-up, status).
 */
class Referral extends Model
{
    /* ------------------------------------------------------------------
     |  Domain constants
     | ------------------------------------------------------------------ */
    public const STATUS_PENDING      = 'pending';
    public const STATUS_SCHEDULED    = 'scheduled';
    public const STATUS_FOR_FOLLOWUP = 'for_followup';
    public const STATUS_COMPLETED    = 'completed';
    public const STATUS_CANCELLED    = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_SCHEDULED,
        self::STATUS_FOR_FOLLOWUP,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
    ];

    /** Human-facing labels — used by filters, tables, and status pills. */
    public const STATUS_LABELS = [
        self::STATUS_PENDING      => 'Pending',
        self::STATUS_SCHEDULED    => 'Scheduled',
        self::STATUS_FOR_FOLLOWUP => 'For follow-up',
        self::STATUS_COMPLETED    => 'Completed',
        self::STATUS_CANCELLED    => 'Cancelled',
    ];

    protected $fillable = [
        'patient_id',
        'visit_id',
        'referred_to',
        'reason',
        'referral_date',
        'status',
        'follow_up_date',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'referral_date'  => 'date',
        'follow_up_date' => 'date',
    ];

    /* ------------------------------------------------------------------
     |  Relationships
     | ------------------------------------------------------------------ */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /** The clinic visit whose consultation data produced this referral. */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(ClinicVisit::class, 'visit_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /* ------------------------------------------------------------------
     |  Accessors
     | ------------------------------------------------------------------ */
    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status]
            ?? ucwords(str_replace('_', ' ', (string) $this->status));
    }

    /** True when this referral is still actionable (not a terminal state). */
    public function isOpen(): bool
    {
        return ! in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_CANCELLED], true);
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
            $q->where('referred_to', 'like', $like)
              ->orWhere('reason',    'like', $like)
              ->orWhere('notes',     'like', $like)
              ->orWhereHas('patient', function (Builder $p) use ($like) {
                  $p->where('first_name', 'like', $like)
                    ->orWhere('middle_name', 'like', $like)
                    ->orWhere('last_name',  'like', $like)
                    ->orWhere('student_or_employee_id', 'like', $like);
              });
        });
    }

    public function scopeOfStatus(Builder $query, ?string $status): Builder
    {
        return $status && in_array($status, self::STATUSES, true)
            ? $query->where('status', $status)
            : $query;
    }

    public function scopeOnDate(Builder $query, ?string $date): Builder
    {
        return $date
            ? $query->whereDate('referral_date', $date)
            : $query;
    }

    public function scopeOnFollowUpDate(Builder $query, ?string $date): Builder
    {
        return $date
            ? $query->whereDate('follow_up_date', $date)
            : $query;
    }

    public function scopeForPatient(Builder $query, int|string|null $patientId): Builder
    {
        return $patientId
            ? $query->where('patient_id', $patientId)
            : $query;
    }

    public function scopeReferredTo(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $term) . '%';
        return $query->where('referred_to', 'like', $like);
    }
}
