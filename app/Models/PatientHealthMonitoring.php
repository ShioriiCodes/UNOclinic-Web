<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Periodic health monitoring entry (Section I of the IT Student Health
 * Record). This is DIFFERENT from a clinic_visits row — these are
 * scheduled preventive snapshots of vitals, not complaint-driven
 * consultations.
 */
class PatientHealthMonitoring extends Model
{
    protected $fillable = [
        'patient_id',
        'monitoring_date',
        'blood_pressure',
        'pulse_rate',
        'respiratory_rate',
        'temperature',
        'height',
        'weight',
        'body_mass_index',
        'remarks',
        'recorded_by',
    ];

    protected $casts = [
        'monitoring_date'   => 'date',
        'height'            => 'decimal:2',
        'weight'            => 'decimal:2',
        'body_mass_index'   => 'decimal:2',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** Convenience scope for the patient-show monitoring panel. */
    public function scopeForPatient(Builder $query, int|string|null $patientId): Builder
    {
        return $patientId
            ? $query->where('patient_id', $patientId)
            : $query;
    }

    /**
     * Compute BMI from height (cm) and weight (kg) when either is set.
     * BMI = kg / (m*m). Returns null when either side is missing.
     */
    public static function calculateBmi(?float $heightCm, ?float $weightKg): ?float
    {
        if (! $heightCm || ! $weightKg || $heightCm <= 0) {
            return null;
        }

        $heightM = $heightCm / 100.0;
        $bmi = $weightKg / ($heightM * $heightM);

        return round($bmi, 2);
    }

    public function getBmiLabelAttribute(): ?string
    {
        $bmi = $this->body_mass_index;
        if ($bmi === null) {
            return null;
        }

        return match (true) {
            $bmi < 18.5 => 'Underweight',
            $bmi < 25   => 'Normal',
            $bmi < 30   => 'Overweight',
            default     => 'Obese',
        };
    }
}
