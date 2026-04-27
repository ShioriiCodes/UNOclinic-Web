<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientAllergy extends Model
{
    public const TYPE_FOOD     = 'food';
    public const TYPE_MEDICINE = 'medicine';
    public const TYPE_OTHERS   = 'others';

    public const TYPES = [
        self::TYPE_FOOD,
        self::TYPE_MEDICINE,
        self::TYPE_OTHERS,
    ];

    public const TYPE_LABELS = [
        self::TYPE_FOOD     => 'Food',
        self::TYPE_MEDICINE => 'Medicine',
        self::TYPE_OTHERS   => 'Others',
    ];

    protected $fillable = [
        'patient_id',
        'allergy_type',
        'allergy_name_or_description',
        'severity',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPE_LABELS[$this->allergy_type]
            ?? ucwords((string) $this->allergy_type);
    }
}
