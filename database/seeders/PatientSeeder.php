<?php

namespace Database\Seeders;

use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class PatientSeeder extends Seeder
{
    /**
     * Seeds a small set of realistic patient records for demo/testing,
     * including one linked to the default client user.
     */
    public function run(): void
    {
        $admin = User::where('email', 'admin@unoclinic.test')->first();
        $staff = User::where('email', 'staff@unoclinic.test')->first();

        // Link one demo record to the default client account so
        // /client/my-record has something to render out of the box.
        $clientUser = User::whereHas('role', fn ($q) => $q->where('name', Role::CLIENT))
            ->where('email', 'client@unoclinic.test')
            ->first();

        $rows = [
            [
                'user_id'                   => $clientUser?->id,
                'patient_type'              => Patient::TYPE_STUDENT,
                'first_name'                => 'Jane',
                'middle_name'               => 'Reyes',
                'last_name'                 => 'Client',
                'suffix'                    => null,
                'sex'                       => Patient::SEX_FEMALE,
                'birth_date'                => '2003-06-14',
                'civil_status'              => 'single',
                'contact_number'            => '0917-555-0101',
                'email'                     => 'client@unoclinic.test',
                'address'                   => 'Brgy. San Miguel, Quezon, Palawan',
                'department_or_course'      => 'BS Information Technology',
                'student_or_employee_id'    => '2025-0001',
                'emergency_contact_name'    => 'Maria Client',
                'emergency_contact_number'  => '0917-555-0102',
                'blood_type'                => 'O+',
                'allergies'                 => 'None known',
                'medical_history'           => 'Healthy. Annual check-ups on file.',
            ],
            [
                'patient_type'              => Patient::TYPE_STUDENT,
                'first_name'                => 'Jose',
                'middle_name'               => 'P.',
                'last_name'                 => 'Dela Cruz',
                'sex'                       => Patient::SEX_MALE,
                'birth_date'                => '2002-11-02',
                'civil_status'              => 'single',
                'contact_number'            => '0917-555-0201',
                'email'                     => 'jose.delacruz@student.psu.edu.ph',
                'address'                   => 'Brgy. Poblacion, Quezon, Palawan',
                'department_or_course'      => 'BS Agricultural Engineering',
                'student_or_employee_id'    => '2024-0450',
                'emergency_contact_name'    => 'Ana Dela Cruz',
                'emergency_contact_number'  => '0917-555-0202',
                'blood_type'                => 'A+',
                'allergies'                 => null,
                'medical_history'           => 'Occasional migraines.',
            ],
            [
                'patient_type'              => Patient::TYPE_STUDENT,
                'first_name'                => 'Maria',
                'last_name'                 => 'Santos',
                'sex'                       => Patient::SEX_FEMALE,
                'birth_date'                => '2004-02-27',
                'civil_status'              => 'single',
                'contact_number'            => '0917-555-0301',
                'email'                     => null,
                'address'                   => 'Brgy. Maligaya, Quezon, Palawan',
                'department_or_course'      => 'BS Elementary Education',
                'student_or_employee_id'    => '2025-0112',
                'emergency_contact_name'    => 'Pedro Santos',
                'emergency_contact_number'  => '0917-555-0302',
                'blood_type'                => 'B+',
                'allergies'                 => 'Penicillin',
                'medical_history'           => 'Asthma since childhood. Uses salbutamol inhaler as needed.',
            ],
            [
                'patient_type'              => Patient::TYPE_FACULTY,
                'first_name'                => 'Anna',
                'middle_name'               => 'M.',
                'last_name'                 => 'Rivera',
                'sex'                       => Patient::SEX_FEMALE,
                'birth_date'                => '1985-09-19',
                'civil_status'              => 'married',
                'contact_number'            => '0917-555-0401',
                'email'                     => 'anna.rivera@psu.edu.ph',
                'address'                   => 'Brgy. Pulot Center, Sofronio Española, Palawan',
                'department_or_course'      => 'College of Teacher Education',
                'student_or_employee_id'    => 'EMP-2015-08',
                'emergency_contact_name'    => 'Mark Rivera',
                'emergency_contact_number'  => '0917-555-0402',
                'blood_type'                => 'AB+',
                'allergies'                 => null,
                'medical_history'           => 'Hypertension, controlled with medication.',
            ],
            [
                'patient_type'              => Patient::TYPE_PERSONNEL,
                'first_name'                => 'Ben',
                'last_name'                 => 'Mendoza',
                'sex'                       => Patient::SEX_MALE,
                'birth_date'                => '1990-05-03',
                'civil_status'              => 'single',
                'contact_number'            => '0917-555-0501',
                'email'                     => 'ben.mendoza@psu.edu.ph',
                'address'                   => 'Brgy. Calumpang, Quezon, Palawan',
                'department_or_course'      => 'Facilities & Maintenance',
                'student_or_employee_id'    => 'EMP-2020-21',
                'emergency_contact_name'    => 'Rose Mendoza',
                'emergency_contact_number'  => '0917-555-0502',
                'blood_type'                => 'O-',
                'allergies'                 => 'Shellfish',
                'medical_history'           => null,
            ],
            [
                'patient_type'              => Patient::TYPE_STUDENT,
                'first_name'                => 'Kevin',
                'last_name'                 => 'Cruz',
                'sex'                       => Patient::SEX_MALE,
                'birth_date'                => '2003-03-10',
                'civil_status'              => 'single',
                'contact_number'            => '0917-555-0601',
                'email'                     => null,
                'address'                   => 'Brgy. Panitian, Quezon, Palawan',
                'department_or_course'      => 'BS Criminology',
                'student_or_employee_id'    => '2024-0812',
                'emergency_contact_name'    => 'Julia Cruz',
                'emergency_contact_number'  => '0917-555-0602',
                'blood_type'                => 'A-',
                'allergies'                 => null,
                'medical_history'           => null,
            ],
        ];

        foreach ($rows as $row) {
            $row['created_by'] = $admin?->id;
            $row['updated_by'] = $staff?->id ?? $admin?->id;

            Patient::updateOrCreate(
                // Use student/employee ID as the natural key for idempotency
                ['student_or_employee_id' => $row['student_or_employee_id']],
                $row
            );
        }
    }
}
