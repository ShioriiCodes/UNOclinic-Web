<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `health_certificates` = requests/approvals for medical clearance, fit-to-work,
 * fit-to-study, OJT clearance, etc.
 *
 * FK assumptions:
 * - patient_id    -> patients.id : restrictOnDelete (paper trail must survive).
 * - requested_by  -> users.id    : nullOnDelete (client user might be purged).
 * - approved_by   -> users.id    : nullOnDelete (admin might leave).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('health_certificates', function (Blueprint $table) {
            $table->id();

            $table->foreignId('patient_id')
                ->constrained('patients')
                ->restrictOnDelete();

            $table->foreignId('requested_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // e.g. 'medical_clearance', 'fit_to_work', 'ojt', 'enrollment'
            $table->string('certificate_type', 50);
            $table->string('purpose', 255);

            // pending | approved | released | rejected
            $table->string('status', 20)->default('pending');

            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('approved_at')->nullable();
            $table->timestamp('released_at')->nullable();

            $table->text('remarks')->nullable();
            $table->string('file_path', 255)->nullable();

            $table->timestamps();

            $table->index(['patient_id', 'status']);
            $table->index('status');
            $table->index('certificate_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('health_certificates');
    }
};
