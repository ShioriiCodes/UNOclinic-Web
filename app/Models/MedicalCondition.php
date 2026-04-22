<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MedicalCondition extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'sort_order'];

    public function patientMedicalHistories(): HasMany
    {
        return $this->hasMany(PatientMedicalHistory::class);
    }
}
