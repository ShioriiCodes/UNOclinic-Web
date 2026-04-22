<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Link a certificate back to the clinic visit whose findings/vitals
 * were used to issue it. This is what lets the IT Health Clearance
 * auto-pull BP / Pulse Rate / Respiratory Rate / O2 Sat / Temperature
 * from the assessment instead of re-encoding them on the certificate.
 *
 * nullOnDelete: if a visit is removed later, the certificate remains
 * as a paper-trail record — we just lose the source linkage.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('health_certificates', function (Blueprint $table) {
            if (! Schema::hasColumn('health_certificates', 'visit_id')) {
                $table->foreignId('visit_id')
                    ->nullable()
                    ->after('patient_id')
                    ->constrained('clinic_visits')
                    ->nullOnDelete();

                $table->index(['visit_id', 'status']);
            }
        });
    }

    public function down(): void
    {
        Schema::table('health_certificates', function (Blueprint $table) {
            if (Schema::hasColumn('health_certificates', 'visit_id')) {
                // Index first (safe even if it doesn't exist — wrap in try).
                try { $table->dropIndex(['visit_id', 'status']); } catch (\Throwable $e) { /* ignore */ }
                $table->dropConstrainedForeignId('visit_id');
            }
        });
    }
};
