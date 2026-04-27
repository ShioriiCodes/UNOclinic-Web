<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Patient extends Model
{
    /* ------------------------------------------------------------------
     |  Domain constants (validated against PatientRequest)
     | ------------------------------------------------------------------ */
    public const TYPE_STUDENT   = 'student';
    public const TYPE_FACULTY   = 'faculty';
    public const TYPE_PERSONNEL = 'personnel';

    public const TYPES = [
        self::TYPE_STUDENT,
        self::TYPE_FACULTY,
        self::TYPE_PERSONNEL,
    ];

    public const SEX_MALE   = 'male';
    public const SEX_FEMALE = 'female';

    public const SEXES = [self::SEX_MALE, self::SEX_FEMALE];

    public const CIVIL_STATUSES = ['single', 'married', 'widowed', 'separated', 'divorced'];

    public const BLOOD_TYPES = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    protected $fillable = [
        'user_id',
        'patient_type',
        'first_name',
        'middle_name',
        'last_name',
        'suffix',
        'sex',
        'birth_date',
        'place_of_birth',
        'civil_status',
        'contact_number',
        'email',
        'address',
        'home_address',
        'present_address',
        'department_or_course',
        'student_or_employee_id',
        'emergency_contact_name',
        'emergency_contact_number',
        'blood_type',
        'allergies',
        'medical_history',
        'profile_photo',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'birth_date' => 'date',
    ];

    /* ------------------------------------------------------------------
     |  Relationships
     | ------------------------------------------------------------------ */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function visits(): HasMany
    {
        return $this->hasMany(ClinicVisit::class);
    }

    public function healthCertificates(): HasMany
    {
        return $this->hasMany(HealthCertificate::class);
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(Referral::class);
    }

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class);
    }

    /* ------------------------------------------------------------------
     |  Student Health Record relationships
     | ------------------------------------------------------------------ */
    public function parents(): HasMany
    {
        return $this->hasMany(PatientParent::class);
    }

    public function guardians(): HasMany
    {
        return $this->hasMany(PatientGuardian::class);
    }

    public function medicalHistories(): HasMany
    {
        return $this->hasMany(PatientMedicalHistory::class);
    }

    public function patientAllergies(): HasMany
    {
        return $this->hasMany(PatientAllergy::class);
    }

    public function medications(): HasMany
    {
        return $this->hasMany(PatientMedication::class);
    }

    public function hospitalizations(): HasMany
    {
        return $this->hasMany(PatientHospitalization::class);
    }

    public function consents(): HasMany
    {
        return $this->hasMany(PatientConsent::class);
    }

    public function healthMonitorings(): HasMany
    {
        return $this->hasMany(PatientHealthMonitoring::class);
    }

    /** Has the patient acknowledged the Student Health Record consent? */
    public function hasAcknowledgedStudentConsent(): bool
    {
        return $this->consents()
            ->where('consent_type', PatientConsent::TYPE_STUDENT_HEALTH_RECORD)
            ->where('status', PatientConsent::STATUS_ACKNOWLEDGED)
            ->exists();
    }

    /* ------------------------------------------------------------------
     |  Accessors
     | ------------------------------------------------------------------ */
    public function getFullNameAttribute(): string
    {
        return trim(implode(' ', array_filter([
            $this->first_name,
            $this->middle_name,
            $this->last_name,
            $this->suffix,
        ])));
    }

    public function getInitialsAttribute(): string
    {
        $parts = array_filter([$this->first_name, $this->last_name]);
        return strtoupper(collect($parts)->map(fn ($p) => substr($p, 0, 1))->join(''));
    }

    public function getAgeAttribute(): ?int
    {
        return $this->birth_date?->age;
    }

    /**
     * Address accessors prefer the specific fields from the Student Health
     * Record form, falling back to the legacy generic `address` column so
     * older records render cleanly.
     */
    public function getDisplayHomeAddressAttribute(): ?string
    {
        return $this->home_address ?: $this->address;
    }

    public function getDisplayPresentAddressAttribute(): ?string
    {
        return $this->present_address ?: $this->address;
    }

    /* ------------------------------------------------------------------
     |  Query scopes (used by PatientController::index)
     | ------------------------------------------------------------------ */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $term) . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('first_name',             'like', $like)
              ->orWhere('middle_name',          'like', $like)
              ->orWhere('last_name',            'like', $like)
              ->orWhere('student_or_employee_id','like', $like)
              ->orWhere('department_or_course', 'like', $like)
              ->orWhere('email',                'like', $like);
        });
    }

    public function scopeOfType(Builder $query, ?string $type): Builder
    {
        return $type && in_array($type, self::TYPES, true)
            ? $query->where('patient_type', $type)
            : $query;
    }

    public function scopeOfSex(Builder $query, ?string $sex): Builder
    {
        return $sex && in_array($sex, self::SEXES, true)
            ? $query->where('sex', $sex)
            : $query;
    }
}
