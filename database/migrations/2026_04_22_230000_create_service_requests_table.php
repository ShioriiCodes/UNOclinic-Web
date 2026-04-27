<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `service_requests`
 *
 * Client-initiated requests (Health Clearance, Medical Certificate,
 * Consultation, Clinic Inquiry). Official clinic records stay admin/
 * staff-controlled — these rows never auto-convert to a visit or a
 * certificate. Admin/staff review, then decide.
 *
 * FK choices:
 *   - user_id    -> users.id        : cascade. If the requester's
 *                                     account is deleted, their open
 *                                     requests go with them.
 *   - patient_id -> patients.id     : nullable, nullOnDelete. A request
 *                                     can outlive its patient row
 *                                     (reporting/trail).
 *   - handled_by -> users.id        : nullable, nullOnDelete. The
 *                                     admin/staff processor — may leave
 *                                     the system later.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_requests', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->foreignId('patient_id')
                ->nullable()
                ->constrained('patients')
                ->nullOnDelete();

            // health_clearance | medical_certificate | consultation | clinic_inquiry
            $table->string('request_type', 40);

            $table->string('subject', 150)->nullable();
            $table->string('purpose', 255)->nullable();
            $table->text('message')->nullable();

            $table->date('related_event_date')->nullable();
            $table->date('preferred_date')->nullable();

            // pending | under_review | approved | rejected | in_progress | completed | released
            $table->string('status', 20)->default('pending');

            $table->text('admin_remarks')->nullable();

            $table->foreignId('handled_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('handled_at')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['patient_id', 'status']);
            $table->index('status');
            $table->index('request_type');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_requests');
    }
};
