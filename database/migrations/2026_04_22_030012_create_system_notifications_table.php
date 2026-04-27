<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Renamed from `notifications` -> `system_notifications` to avoid any
 * collision with Laravel's built-in notifications table (which is opt-in
 * via `php artisan notifications:table`). Keeping ours separate means both
 * can coexist if we ever adopt Laravel's Notification facade.
 *
 * FK: user_id -> users.id : cascadeOnDelete. A user's personal inbox
 * disappears with the user account — nothing to keep for audit purposes
 * (audit_logs handles that).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_notifications', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('title', 200);
            $table->text('message');

            // e.g. 'certificate_approved', 'visit_reminder', 'stock_low'
            $table->string('type', 50)->nullable();

            $table->boolean('is_read')->default(false);

            $table->timestamps();

            $table->index(['user_id', 'is_read']);
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_notifications');
    }
};
