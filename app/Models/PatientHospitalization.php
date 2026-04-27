<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientHospitalization extends Model
{
    protected $fillable = [
        'patient_id',
        'description',
        'hospitalization_date',
        'hospital_name',
        'notes',
    ];

    protected $casts = [
        'hospitalization_date' => 'date',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
}
