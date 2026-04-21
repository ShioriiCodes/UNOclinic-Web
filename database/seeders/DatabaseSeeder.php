<?php

namespace Database\Seeders;

use App\Models\ClientProfile;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(RoleSeeder::class);

        $admin = Role::where('name', Role::ADMIN)->first();
        $staff = Role::where('name', Role::STAFF)->first();
        $client = Role::where('name', Role::CLIENT)->first();

        User::updateOrCreate(
            ['email' => 'admin@unoclinic.test'],
            [
                'name'     => 'System Admin',
                'password' => Hash::make('password123'),
                'role_id'  => $admin->id,
            ]
        );

        User::updateOrCreate(
            ['email' => 'staff@unoclinic.test'],
            [
                'name'     => 'Clinic Staff',
                'password' => Hash::make('password123'),
                'role_id'  => $staff->id,
            ]
        );

        $clientUser = User::updateOrCreate(
            ['email' => 'client@unoclinic.test'],
            [
                'name'     => 'Jane Client',
                'password' => Hash::make('password123'),
                'role_id'  => $client->id,
            ]
        );

        ClientProfile::updateOrCreate(
            ['user_id' => $clientUser->id],
            [
                'student_id'         => '2025-0001',
                'course_or_position' => 'BS Information Technology',
                'contact_number'     => '0900-000-0000',
                'address'            => 'Sample Address',
            ]
        );

        // Patients (demo data) - runs AFTER users so it can link
        // the default client account to a patient record.
        $this->call(PatientSeeder::class);
    }
}
