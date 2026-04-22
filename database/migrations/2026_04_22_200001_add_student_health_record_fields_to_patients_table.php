<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds three profile fields used by the IT Student Health Record Clinic form:
 *
 *   - place_of_birth   : the "Place of Birth" text field.
 *   - home_address     : "Home Address" (permanent address, separate from current).
 *   - present_address  : "Present Address" (where the student currently stays).
 *
 * The existing `address` column is kept as a legacy/general fallback so older
 * records don't lose data. The Patient model exposes accessors that prefer
 * the new specific fields and fall back to `address` when needed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            if (! Schema::hasColumn('patients', 'place_of_birth')) {
                $table->string('place_of_birth', 150)->nullable()->after('birth_date');
            }
            if (! Schema::hasColumn('patients', 'home_address')) {
                $table->string('home_address', 255)->nullable()->after('address');
            }
            if (! Schema::hasColumn('patients', 'present_address')) {
                $table->string('present_address', 255)->nullable()->after('home_address');
            }
        });
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            foreach (['place_of_birth', 'home_address', 'present_address'] as $col) {
                if (Schema::hasColumn('patients', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
