<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            Role::ADMIN  => 'Full access to UNOclinic — manages users, patients, inventory, certificates, and system settings.',
            Role::STAFF  => 'Clinic staff / nurse — records visits, processes certificates, manages referrals and inventory usage.',
            Role::CLIENT => 'Student, faculty, or personnel — views their own patient record, visits, and certificate status.',
        ];

        foreach ($roles as $name => $description) {
            Role::updateOrCreate(
                ['name' => $name],
                ['description' => $description],
            );
        }
    }
}
