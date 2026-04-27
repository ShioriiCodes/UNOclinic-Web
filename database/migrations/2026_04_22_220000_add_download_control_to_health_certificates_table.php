<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds certificate download-control fields to health_certificates.
 *
 * Business rule: a client can only download their own certificate
 * when it is released AND explicitly authorized by an admin.
 *
 *   - is_downloadable      : admin flipped the download gate on.
 *   - downloadable_at      : when that authorization happened.
 *   - download_enabled_by  : which admin user authorized it.
 *
 * Safe re-runnable — every column is guarded with hasColumn() so
 * re-applying the migration on an existing DB is a no-op.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('health_certificates', function (Blueprint $table) {
            if (! Schema::hasColumn('health_certificates', 'is_downloadable')) {
                $table->boolean('is_downloadable')
                    ->default(false)
                    ->after('file_path');
                $table->index(['patient_id', 'is_downloadable'], 'hc_patient_dl_idx');
            }

            if (! Schema::hasColumn('health_certificates', 'downloadable_at')) {
                $table->timestamp('downloadable_at')
                    ->nullable()
                    ->after('is_downloadable');
            }

            if (! Schema::hasColumn('health_certificates', 'download_enabled_by')) {
                $table->foreignId('download_enabled_by')
                    ->nullable()
                    ->after('downloadable_at')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('health_certificates', function (Blueprint $table) {
            if (Schema::hasColumn('health_certificates', 'download_enabled_by')) {
                // FK + column drop — wrapped so down() stays idempotent
                // even if the FK was previously removed manually.
                try {
                    $table->dropForeign(['download_enabled_by']);
                } catch (\Throwable $e) {
                    // ignore — FK may already be gone
                }
                $table->dropColumn('download_enabled_by');
            }

            if (Schema::hasColumn('health_certificates', 'downloadable_at')) {
                $table->dropColumn('downloadable_at');
            }

            if (Schema::hasColumn('health_certificates', 'is_downloadable')) {
                try {
                    $table->dropIndex('hc_patient_dl_idx');
                } catch (\Throwable $e) {
                    // index name may differ on existing installs — safe to ignore
                }
                $table->dropColumn('is_downloadable');
            }
        });
    }
};
