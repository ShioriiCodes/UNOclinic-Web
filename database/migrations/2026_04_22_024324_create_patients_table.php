<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();

            // Optional link to a client user account (a client can have
            // at most one patient record, enforced by unique()).
            $table->foreignId('user_id')
                ->nullable()
                ->unique()
                ->constrained('users')
                ->nullOnDelete();

            // Category of patient: student / faculty / personnel.
            // Kept as string for simplicity; enforced at the app layer via
            // Patient::TYPES and the PatientRequest validator.
            $table->string('patient_type', 20);

            $table->string('first_name', 80);
            $table->string('middle_name', 80)->nullable();
            $table->string('last_name', 80);
            $table->string('suffix', 15)->nullable();

            $table->string('sex', 10);
            $table->date('birth_date');
            $table->string('civil_status', 20)->nullable();

            $table->string('contact_number', 30);
            $table->string('email', 150)->nullable();
            $table->string('address', 255);

            $table->string('department_or_course', 120);

            // Campus-issued student / employee ID (unique when provided).
            $table->string('student_or_employee_id', 50)->nullable()->unique();

            $table->string('emergency_contact_name', 120);
            $table->string('emergency_contact_number', 30);

            $table->string('blood_type', 5)->nullable();
            $table->text('allergies')->nullable();
            $table->text('medical_history')->nullable();

            $table->string('profile_photo', 255)->nullable();

            // Audit fields (nullable so records aren't lost if a staff user
            // is later removed).
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            // Index hot lookup paths used by search/filters.
            $table->index('patient_type');
            $table->index('sex');
            $table->index('last_name');
            $table->index('department_or_course');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
