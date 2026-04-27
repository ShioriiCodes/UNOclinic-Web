<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `announcements` = broadcast notices visible inside the system dashboards.
 *
 * target_role is NULL when the announcement is for EVERYONE. Otherwise it
 * should match a role name from the `roles` table ('admin', 'staff',
 * 'client'). Kept as a simple string for portability.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->text('content');
            $table->string('target_role', 30)->nullable();

            $table->foreignId('posted_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // active | archived | draft
            $table->string('status', 20)->default('active');

            $table->timestamps();

            $table->index('target_role');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
