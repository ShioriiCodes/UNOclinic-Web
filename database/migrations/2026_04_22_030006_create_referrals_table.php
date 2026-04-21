<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `referrals` = when the clinic refers a patient to an outside provider
 * (hospital, specialist, etc.).
 *
 * FK assumptions:
 * - patient_id -> patients.id        : restrictOnDelete (follow-up trail).
 * - visit_id   -> clinic_visits.id   : nullOnDelete. A referral can outlive
 *   its origin visit record for reporting/archiving, so we soft-detach.
 * - created_by -> users.id           : nullOnDelete.
 *
 * NOTE: the FK column is named `visit_id` per the ERD, but it actually
 * references the `clinic_visits` table, hence the explicit constrained().
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referrals', function (Blueprint $table) {
            $table->id();

            $table->foreignId('patient_id')
                ->constrained('patients')
                ->restrictOnDelete();

            $table->foreignId('visit_id')
                ->nullable()
                ->constrained('clinic_visits')
                ->nullOnDelete();

            $table->string('referred_to', 150);
            $table->text('reason');
            $table->date('referral_date');

            // pending | scheduled | completed | cancelled
            $table->string('status', 20)->default('pending');

            $table->date('follow_up_date')->nullable();
            $table->text('notes')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['patient_id', 'status']);
            $table->index('referral_date');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referrals');
    }
};
