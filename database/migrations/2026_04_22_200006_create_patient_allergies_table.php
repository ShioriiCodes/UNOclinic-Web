<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Section F: allergies (food / medicine / others). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_allergies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')
                ->constrained('patients')
                ->cascadeOnDelete();
            // 'food' | 'medicine' | 'others'
            $table->string('allergy_type', 20);
            $table->string('allergy_name_or_description', 255);
            $table->string('severity', 30)->nullable();
            $table->timestamps();

            $table->index(['patient_id', 'allergy_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_allergies');
    }
};
