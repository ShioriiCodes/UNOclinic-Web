<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Section I: Periodic Health Monitoring Table.
 *
 * Different from clinic_visits — these are scheduled, preventive snapshots
 * of vitals (BP, pulse, RR, temp, H/W, BMI) rather than complaint-driven
 * consultations. Both tables can coexist per patient without conflict.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_health_monitorings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')
                ->constrained('patients')
                ->cascadeOnDelete();

            $table->date('monitoring_date');
            $table->string('blood_pressure', 20)->nullable();
            $table->string('pulse_rate', 20)->nullable();
            $table->string('respiratory_rate', 20)->nullable();
            $table->string('temperature', 20)->nullable();
            // cm / kg, stored as decimal(5,2) for reasonable precision
            $table->decimal('height', 5, 2)->nullable();
            $table->decimal('weight', 5, 2)->nullable();
            $table->decimal('body_mass_index', 5, 2)->nullable();
            $table->string('remarks', 500)->nullable();

            $table->foreignId('recorded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['patient_id', 'monitoring_date']);
            $table->index('monitoring_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_health_monitorings');
    }
};
