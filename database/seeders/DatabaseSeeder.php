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

        // Master list of medical conditions (Section D of the IT Student
        // Health Record Clinic form) — referenced by patient_medical_histories.
        $this->call(MedicalConditionSeeder::class);

        // Patients (demo data) - runs AFTER users so it can link
        // the default client account to a patient record.
        $this->call(PatientSeeder::class);

        // Default inventory categories (Medicine, Medical Supply, etc.).
        // Items/batches are added by clinic staff at runtime, not seeded.
        $this->call(InventoryCategorySeeder::class);

        // System-level admin-configurable defaults (clinic info, disclaimer, etc.).
        $this->call(SettingsSeeder::class);
    }
}
