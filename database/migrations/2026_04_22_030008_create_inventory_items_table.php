<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `inventory_items` = the catalog entry (e.g. "Paracetamol 500mg tab").
 * Stock quantities live in `inventory_batches`; this table is the item def.
 *
 * FK assumption:
 * - category_id -> inventory_categories.id : restrictOnDelete. A category
 *   should not be deletable while items still reference it — protects data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('category_id')
                ->constrained('inventory_categories')
                ->restrictOnDelete();

            $table->string('item_name', 150);
            $table->string('description', 255)->nullable();

            // e.g. 'tablet', 'bottle', 'box', 'piece'
            $table->string('unit', 30);

            $table->integer('reorder_level')->default(0);
            $table->boolean('is_expirable')->default(true);

            // active | inactive | discontinued
            $table->string('status', 20)->default('active');

            $table->timestamps();

            $table->index('item_name');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
    }
};
