<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Section G: history of hospitalizations. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_hospitalizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')
                ->constrained('patients')
                ->cascadeOnDelete();
            $table->string('description', 255);
            $table->date('hospitalization_date')->nullable();
            $table->string('hospital_name', 150)->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->index('patient_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_hospitalizations');
    }
};
