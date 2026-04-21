<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `inventory_transactions` = stock ledger entries (in/out/adjust).
 *
 * FK assumptions:
 * - inventory_batch_id -> inventory_batches.id : cascadeOnDelete.
 * - inventory_item_id  -> inventory_items.id   : cascadeOnDelete.
 *   Note: both cascades target the same child table; MySQL allows multiple
 *   ON DELETE CASCADE paths as long as the action is identical on both.
 * - performed_by       -> users.id             : nullOnDelete.
 *
 * transaction_type values (app-enforced):
 *   'in'       — stock received
 *   'out'      — stock dispensed
 *   'adjust'   — manual correction
 *   'expired'  — written off due to expiration
 *   'return'   — returned to supplier
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_transactions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('inventory_batch_id')
                ->constrained('inventory_batches')
                ->cascadeOnDelete();

            $table->foreignId('inventory_item_id')
                ->constrained('inventory_items')
                ->cascadeOnDelete();

            $table->string('transaction_type', 20);
            $table->integer('quantity');
            $table->date('transaction_date');
            $table->string('reference_note', 255)->nullable();

            $table->foreignId('performed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['inventory_item_id', 'transaction_date']);
            $table->index('transaction_type');
            $table->index('transaction_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_transactions');
    }
};
