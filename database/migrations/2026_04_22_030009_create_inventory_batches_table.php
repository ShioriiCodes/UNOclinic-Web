<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `inventory_batches` = a specific shipment/lot of an item.
 * Allows us to track expiration per-batch and FIFO/FEFO dispensing.
 *
 * FK assumptions:
 * - inventory_item_id -> inventory_items.id : cascadeOnDelete. If an item
 *   definition is removed, its batches are meaningless.
 * - created_by        -> users.id           : nullOnDelete.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_batches', function (Blueprint $table) {
            $table->id();

            $table->foreignId('inventory_item_id')
                ->constrained('inventory_items')
                ->cascadeOnDelete();

            $table->string('batch_number', 60)->nullable();
            $table->integer('quantity_received');
            $table->integer('quantity_available');
            $table->date('expiration_date')->nullable();
            $table->date('date_received');
            $table->string('supplier', 150)->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['inventory_item_id', 'expiration_date']);
            $table->index('expiration_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_batches');
    }
};
