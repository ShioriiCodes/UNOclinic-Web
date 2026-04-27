<?php

namespace Database\Seeders;

use App\Models\InventoryCategory;
use Illuminate\Database\Seeder;

/**
 * Seed the four default inventory categories used by the clinic.
 * Idempotent — safe to re-run.
 */
class InventoryCategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach (InventoryCategory::DEFAULTS as $name => $description) {
            InventoryCategory::updateOrCreate(
                ['name' => $name],
                ['description' => $description]
            );
        }
    }
}
