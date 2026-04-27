<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Align `clinic_visits` with the PSU Quezon Campus IT Client Form.
 *
 * The paper form captures:
 *   - Oxygen Saturation (new vital)
 *   - Action Taken       (what the nurse did)
 *   - Medications Given  (what was dispensed)
 *   - Health Teachings   (patient education / advice given)
 *
 * The paper form has NO explicit "assessment" field, so we relax
 * assessment from required to nullable — staff should still be able
 * to encode one when needed, but it's no longer blocking.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinic_visits', function (Blueprint $table) {
            if (! Schema::hasColumn('clinic_visits', 'oxygen_saturation')) {
                $table->string('oxygen_saturation', 10)
                    ->nullable()
                    ->after('respiratory_rate');
            }

            if (! Schema::hasColumn('clinic_visits', 'action_taken')) {
                $table->text('action_taken')
                    ->nullable()
                    ->after('assessment');
            }

            if (! Schema::hasColumn('clinic_visits', 'medications_given')) {
                $table->text('medications_given')
                    ->nullable()
                    ->after('action_taken');
            }

            if (! Schema::hasColumn('clinic_visits', 'health_teachings')) {
                $table->text('health_teachings')
                    ->nullable()
                    ->after('medications_given');
            }
        });

        // Relax `assessment` to nullable — the IT Client Form doesn't have
        // an explicit assessment field, so staff shouldn't be blocked by it.
        // (Safe column-type change; Laravel 11/12 handles this natively.)
        Schema::table('clinic_visits', function (Blueprint $table) {
            $table->text('assessment')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('clinic_visits', function (Blueprint $table) {
            foreach (['health_teachings', 'medications_given', 'action_taken', 'oxygen_saturation'] as $col) {
                if (Schema::hasColumn('clinic_visits', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        // Restore assessment to NOT NULL only if every row has a value.
        // Otherwise leave it nullable to avoid breaking the rollback.
        if (! DB::table('clinic_visits')->whereNull('assessment')->exists()) {
            Schema::table('clinic_visits', function (Blueprint $table) {
                $table->text('assessment')->nullable(false)->change();
            });
        }
    }
};
