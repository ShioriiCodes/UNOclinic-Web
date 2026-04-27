<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientConsent extends Model
{
    public const TYPE_STUDENT_HEALTH_RECORD = 'student_health_record';

    public const STATUS_ACKNOWLEDGED = 'acknowledged';
    public const STATUS_REVOKED      = 'revoked';

    public const STATUSES = [
        self::STATUS_ACKNOWLEDGED,
        self::STATUS_REVOKED,
    ];

    protected $fillable = [
        'patient_id',
        'consent_type',
        'consent_text',
        'signed_name',
        'signed_at',
        'status',
        'recorded_by',
    ];

    protected $casts = [
        'signed_at' => 'datetime',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function isAcknowledged(): bool
    {
        return $this->status === self::STATUS_ACKNOWLEDGED;
    }
}
