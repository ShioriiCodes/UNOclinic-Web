<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `audit_logs` = append-only trail of who-did-what-and-when inside the system.
 *
 * Uses only `created_at` (no updated_at) because audit rows should be
 * immutable by design.
 *
 * FK: user_id -> users.id : nullOnDelete. If the user is purged, the log
 * survives but loses the actor link — intentional, to preserve forensics.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('action', 80);
            $table->string('module', 80);
            $table->text('description');
            $table->string('ip_address', 45)->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(['module', 'action']);
            $table->index('user_id');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
