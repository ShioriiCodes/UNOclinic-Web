<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `attachments` = metadata for files uploaded somewhere in the system.
 * We store only the path/filename here — actual blobs live on disk
 * (storage/app/public) or a shared-hosting file folder.
 *
 * Polymorphic-ish: an attachment can belong to at most one of
 * (patient, visit, certificate). All three FKs are nullable; the app
 * layer enforces "exactly one parent".
 *
 * FK assumptions:
 * - patient_id     -> patients.id           : cascadeOnDelete
 * - visit_id       -> clinic_visits.id      : cascadeOnDelete
 * - certificate_id -> health_certificates.id: cascadeOnDelete
 * - uploaded_by    -> users.id              : nullOnDelete
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attachments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('patient_id')
                ->nullable()
                ->constrained('patients')
                ->cascadeOnDelete();

            $table->foreignId('visit_id')
                ->nullable()
                ->constrained('clinic_visits')
                ->cascadeOnDelete();

            $table->foreignId('certificate_id')
                ->nullable()
                ->constrained('health_certificates')
                ->cascadeOnDelete();

            $table->string('file_name', 255);
            $table->string('file_path', 255);
            $table->string('file_type', 80);

            $table->foreignId('uploaded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index('patient_id');
            $table->index('visit_id');
            $table->index('certificate_id');
            $table->index('file_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
    }
};
