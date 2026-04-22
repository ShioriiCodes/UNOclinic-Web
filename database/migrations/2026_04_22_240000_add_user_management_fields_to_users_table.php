<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add fields required by the User Management / Staff Creation Module.
 *
 *   - contact_number : optional phone (admins record it when they
 *     create a staff account; clients may self-supply theirs via
 *     the existing client profile).
 *
 *   - created_by     : FK to users.id, nullable. Records which admin
 *     provisioned a given account. Nulled on delete so removing an
 *     admin doesn't cascade and wipe the staff they created.
 *
 * Safe, idempotent alter migration — guards each column with
 * `Schema::hasColumn()` so it can be re-run without blowing up.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'contact_number')) {
                $table->string('contact_number', 40)->nullable()->after('email');
            }

            if (! Schema::hasColumn('users', 'created_by')) {
                $table->foreignId('created_by')
                    ->nullable()
                    ->after('status')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'created_by')) {
                $table->dropForeign(['created_by']);
                $table->dropColumn('created_by');
            }
            if (Schema::hasColumn('users', 'contact_number')) {
                $table->dropColumn('contact_number');
            }
        });
    }
};
