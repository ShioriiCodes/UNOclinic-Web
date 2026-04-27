<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Section H: declaration and Data Subject Consent Form.
 *
 * `consent_type` keeps this extensible — at capstone we only use
 * 'student_health_record', but future consents (telehealth, release of
 * medical info to employer, etc.) can be added without schema changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')
                ->constrained('patients')
                ->cascadeOnDelete();
            $table->string('consent_type', 60)->default('student_health_record');
            $table->text('consent_text')->nullable();
            $table->string('signed_name', 150);
            $table->dateTime('signed_at');
            // acknowledged | revoked
            $table->string('status', 20)->default('acknowledged');
            $table->foreignId('recorded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['patient_id', 'consent_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_consents');
    }
};
