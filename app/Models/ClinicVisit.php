<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * ClinicVisit
 *
 * A single encounter of a patient with the clinic. Backed by the
 * `clinic_visits` table created in migration 2026_04_22_030004.
 */
class ClinicVisit extends Model
{
    /* ------------------------------------------------------------------
     |  Domain constants
     | ------------------------------------------------------------------ */
    public const STATUS_PENDING   = 'pending';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_REFERRED  = 'referred';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_COMPLETED,
        self::STATUS_REFERRED,
        self::STATUS_CANCELLED,
    ];

    protected $fillable = [
        'patient_id',
        'visit_date',
        'visit_time',
        'chief_complaint',

        // Vital signs (match PSU IT Client Form)
        'temperature',
        'blood_pressure',
        'pulse_rate',
        'respiratory_rate',
        'oxygen_saturation',
        'weight',
        'height',

        // Consultation details (PSU IT Client Form)
        'assessment',          // optional — not on paper form but kept for extensibility
        'action_taken',
        'medications_given',
        'health_teachings',
        'treatment',           // legacy; synonym for action_taken kept for back-compat
        'notes',

        'attended_by',
        'status',
    ];

    protected $casts = [
        'visit_date' => 'date',
    ];

    /* ------------------------------------------------------------------
     |  Relationships
     | ------------------------------------------------------------------ */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function attendant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'attended_by');
    }

    /** Certificates that were issued based on this visit's findings. */
    public function healthCertificates(): HasMany
    {
        return $this->hasMany(HealthCertificate::class, 'visit_id');
    }

    /** Referrals generated from this visit's consultation data. */
    public function referrals(): HasMany
    {
        return $this->hasMany(Referral::class, 'visit_id');
    }

    /* ------------------------------------------------------------------
     |  Accessors
     | ------------------------------------------------------------------ */

    /** Human label for the status, e.g. "In progress", "Completed". */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING   => 'Pending',
            self::STATUS_COMPLETED => 'Completed',
            self::STATUS_REFERRED  => 'Referred',
            self::STATUS_CANCELLED => 'Cancelled',
            default                => ucfirst((string) $this->status),
        };
    }

    /** "Apr 22, 2026 · 10:30 AM" style summary for list rows & detail header. */
    public function getVisitSummaryAttribute(): string
    {
        $date = optional($this->visit_date)->format('M j, Y');
        $time = $this->visit_time
            ? \Illuminate\Support\Carbon::parse($this->visit_time)->format('g:i A')
            : null;

        return trim(($date ?? '') . ($time ? ' · ' . $time : ''));
    }

    /* ------------------------------------------------------------------
     |  Query scopes (used by VisitController::index)
     | ------------------------------------------------------------------ */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $term) . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('chief_complaint',   'like', $like)
              ->orWhere('assessment',      'like', $like)
              ->orWhere('action_taken',    'like', $like)
              ->orWhere('medications_given','like', $like)
              ->orWhere('health_teachings','like', $like)
              ->orWhere('treatment',       'like', $like)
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
        if (! $date) {
            return $query;
        }

        try {
            $parsed = \Illuminate\Support\Carbon::parse($date)->toDateString();
        } catch (\Throwable $e) {
            return $query;
        }

        return $query->whereDate('visit_date', $parsed);
    }

    public function scopeForPatient(Builder $query, int|string|null $patientId): Builder
    {
        return $patientId
            ? $query->where('patient_id', $patientId)
            : $query;
    }

    public function scopeAttendedBy(Builder $query, int|string|null $userId): Builder
    {
        return $userId
            ? $query->where('attended_by', $userId)
            : $query;
    }
}
