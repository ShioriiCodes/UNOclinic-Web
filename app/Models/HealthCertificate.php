<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * HealthCertificate
 *
 * Covers every certificate the clinic issues. The PSU Quezon Campus
 * "IT Health Clearance" is one concrete `certificate_type` handled by
 * this model — it is deliberately distinct from a Medical Certificate
 * so the two can never be confused downstream (different disclaimer,
 * different legal meaning).
 */
class HealthCertificate extends Model
{
    /* ------------------------------------------------------------------
     |  Domain constants
     | ------------------------------------------------------------------ */

    /** The IT form the clinic actually uses. */
    public const TYPE_HEALTH_CLEARANCE   = 'health_clearance';

    /** Full medical certificate — different legal weight, not the IT form. */
    public const TYPE_MEDICAL_CERTIFICATE = 'medical_certificate';

    /** Legacy / other common templates we still want to accept. */
    public const TYPE_FIT_TO_WORK  = 'fit_to_work';
    public const TYPE_FIT_TO_STUDY = 'fit_to_study';
    public const TYPE_OJT          = 'ojt';
    public const TYPE_ENROLLMENT   = 'enrollment';

    public const TYPES = [
        self::TYPE_HEALTH_CLEARANCE,
        self::TYPE_MEDICAL_CERTIFICATE,
        self::TYPE_FIT_TO_WORK,
        self::TYPE_FIT_TO_STUDY,
        self::TYPE_OJT,
        self::TYPE_ENROLLMENT,
    ];

    /** Human-facing labels — used in filters, tables, form selects. */
    public const TYPE_LABELS = [
        self::TYPE_HEALTH_CLEARANCE    => 'Health Clearance',
        self::TYPE_MEDICAL_CERTIFICATE => 'Medical Certificate',
        self::TYPE_FIT_TO_WORK         => 'Fit to Work',
        self::TYPE_FIT_TO_STUDY        => 'Fit to Study',
        self::TYPE_OJT                 => 'OJT Clearance',
        self::TYPE_ENROLLMENT          => 'Enrollment Certificate',
    ];

    public const STATUS_PENDING   = 'pending';
    public const STATUS_APPROVED  = 'approved';
    public const STATUS_RELEASED  = 'released';
    public const STATUS_REJECTED  = 'rejected';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_RELEASED,
        self::STATUS_REJECTED,
    ];

    /** Where the certificate request originated. */
    public const SOURCE_WALK_IN                         = 'walk_in';
    public const SOURCE_REFERRAL_FOR_MEDICAL_CERTIFICATE = 'referral_for_medical_certificate';

    public const SOURCES = [
        self::SOURCE_WALK_IN,
        self::SOURCE_REFERRAL_FOR_MEDICAL_CERTIFICATE,
    ];

    public const SOURCE_LABELS = [
        self::SOURCE_WALK_IN                          => 'Walk-in request',
        self::SOURCE_REFERRAL_FOR_MEDICAL_CERTIFICATE => 'Referral for Medical Certificate',
    ];

    protected $fillable = [
        'patient_id',
        'visit_id',
        'requested_by',
        'certificate_type',
        'purpose',
        'request_source',
        'related_event_date',
        'status',
        'approved_by',
        'approved_at',
        'released_at',
        'remarks',
        'file_path',
        'is_downloadable',
        'downloadable_at',
        'download_enabled_by',
    ];

    protected $casts = [
        'approved_at'        => 'datetime',
        'released_at'        => 'datetime',
        'related_event_date' => 'date',
        'is_downloadable'    => 'boolean',
        'downloadable_at'    => 'datetime',
    ];

    /* ------------------------------------------------------------------
     |  Relationships
     | ------------------------------------------------------------------ */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /** The clinic visit whose findings were used to issue this certificate. */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(ClinicVisit::class, 'visit_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** Admin who authorized the client download. */
    public function downloadEnabledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'download_enabled_by');
    }

    /* ------------------------------------------------------------------
     |  Accessors
     | ------------------------------------------------------------------ */
    public function getTypeLabelAttribute(): string
    {
        return self::TYPE_LABELS[$this->certificate_type]
            ?? ucwords(str_replace('_', ' ', (string) $this->certificate_type));
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING  => 'Pending',
            self::STATUS_APPROVED => 'Approved',
            self::STATUS_RELEASED => 'Released',
            self::STATUS_REJECTED => 'Rejected',
            default               => ucfirst((string) $this->status),
        };
    }

    /** True if this certificate is specifically the PSU IT Health Clearance. */
    public function isHealthClearance(): bool
    {
        return $this->certificate_type === self::TYPE_HEALTH_CLEARANCE;
    }

    /** True if this is a formal medical certificate (legally distinct). */
    public function isMedicalCertificate(): bool
    {
        return $this->certificate_type === self::TYPE_MEDICAL_CERTIFICATE;
    }

    /** True if this came from the PSU "IT Referral for Medical Certificate" form. */
    public function isReferralForMedicalCertificate(): bool
    {
        return $this->request_source === self::SOURCE_REFERRAL_FOR_MEDICAL_CERTIFICATE;
    }

    /** True when the certificate can currently be downloaded by the client. */
    public function isClientDownloadable(): bool
    {
        return $this->status === self::STATUS_RELEASED
            && (bool) $this->is_downloadable;
    }

    /**
     * Ownership check used by the client download endpoint.
     * A certificate is "owned" by a user when that user is linked to
     * the same patient record the certificate belongs to.
     */
    public function isOwnedBy(?User $user): bool
    {
        if (! $user || ! $this->patient_id) {
            return false;
        }

        // Use the already-loaded patient where possible to avoid an N+1
        // on the client download endpoint.
        $patient = $this->relationLoaded('patient')
            ? $this->getRelation('patient')
            : $this->patient()->first();

        return $patient && (int) $patient->user_id === (int) $user->id;
    }

    public function getSourceLabelAttribute(): string
    {
        if (! $this->request_source) {
            return '—';
        }

        return self::SOURCE_LABELS[$this->request_source]
            ?? ucwords(str_replace('_', ' ', $this->request_source));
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
            $q->where('purpose',  'like', $like)
              ->orWhere('remarks','like', $like)
              ->orWhereHas('patient', function (Builder $p) use ($like) {
                  $p->where('first_name', 'like', $like)
                    ->orWhere('middle_name', 'like', $like)
                    ->orWhere('last_name',  'like', $like)
                    ->orWhere('student_or_employee_id', 'like', $like);
              });
        });
    }

    public function scopeOfType(Builder $query, ?string $type): Builder
    {
        return $type && in_array($type, self::TYPES, true)
            ? $query->where('certificate_type', $type)
            : $query;
    }

    public function scopeOfStatus(Builder $query, ?string $status): Builder
    {
        return $status && in_array($status, self::STATUSES, true)
            ? $query->where('status', $status)
            : $query;
    }

    public function scopeForPatient(Builder $query, int|string|null $patientId): Builder
    {
        return $patientId
            ? $query->where('patient_id', $patientId)
            : $query;
    }

    public function scopeOfSource(Builder $query, ?string $source): Builder
    {
        return $source && in_array($source, self::SOURCES, true)
            ? $query->where('request_source', $source)
            : $query;
    }
}
