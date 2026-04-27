<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Junction between patients and medical_conditions — Section D of the
 * Student Health Record form. Each row = one condition a patient has /
 * had, with optional date and notes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_medical_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')
                ->constrained('patients')
                ->cascadeOnDelete();
            $table->foreignId('medical_condition_id')
                ->constrained('medical_conditions')
                ->restrictOnDelete();
            $table->date('date_occurred')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->unique(['patient_id', 'medical_condition_id']);
            $table->index('patient_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_medical_histories');
    }
};
