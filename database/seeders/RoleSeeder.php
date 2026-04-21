<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([Role::ADMIN, Role::STAFF, Role::CLIENT] as $name) {
            Role::firstOrCreate(['name' => $name]);
        }
    }
}
