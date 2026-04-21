<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `clinic_visits` = one encounter of a patient with the clinic.
 *
 * FK assumptions:
 * - patient_id  -> patients.id  : restrictOnDelete. Clinical history must NOT
 *   silently disappear if an admin soft-purges a patient record.
 * - attended_by -> users.id     : nullOnDelete. If the staff account is
 *   removed, the visit stays; we just lose the "attended by" attribution.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinic_visits', function (Blueprint $table) {
            $table->id();

            $table->foreignId('patient_id')
                ->constrained('patients')
                ->restrictOnDelete();

            $table->date('visit_date');
            $table->time('visit_time');

            $table->text('chief_complaint');

            // Vitals — kept as strings for capstone flexibility (e.g. "120/80").
            $table->string('temperature', 10)->nullable();
            $table->string('blood_pressure', 15)->nullable();
            $table->string('pulse_rate', 10)->nullable();
            $table->string('respiratory_rate', 10)->nullable();
            $table->string('weight', 10)->nullable();
            $table->string('height', 10)->nullable();

            $table->text('assessment');
            $table->text('treatment')->nullable();
            $table->text('notes')->nullable();

            $table->foreignId('attended_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // completed | in_progress | cancelled
            $table->string('status', 20)->default('completed');

            $table->timestamps();

            $table->index(['patient_id', 'visit_date']);
            $table->index('visit_date');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_visits');
    }
};
