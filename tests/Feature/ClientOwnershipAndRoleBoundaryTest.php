<?php

namespace Tests\Feature;

use App\Models\ClinicVisit;
use App\Models\HealthCertificate;
use App\Models\Patient;
use App\Models\Referral;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientOwnershipAndRoleBoundaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_and_client_cannot_access_admin_user_management_index(): void
    {
        [$admin, $staff, $client] = $this->seedBasicUsers();

        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($staff)->get('/admin/users')->assertForbidden();
        $this->actingAs($client)->get('/admin/users')->assertForbidden();
    }

    public function test_client_cannot_view_other_clients_visit_certificate_referral_or_request(): void
    {
        [, , $clientA] = $this->seedBasicUsers('clienta@uno.test');
        [, , $clientB] = $this->seedBasicUsers('clientb@uno.test');

        $patientA = Patient::create([
            'user_id' => $clientA->id,
            'patient_type' => Patient::TYPE_STUDENT,
            'first_name' => 'Client',
            'middle_name' => null,
            'last_name' => 'A',
            'suffix' => null,
            'sex' => Patient::SEX_MALE,
            'birth_date' => '2002-01-01',
            'civil_status' => 'single',
            'contact_number' => '09170000001',
            'email' => 'clienta@uno.test',
            'address' => 'Address A',
            'department_or_course' => 'BSIT',
            'student_or_employee_id' => '2026-A',
            'emergency_contact_name' => 'EC A',
            'emergency_contact_number' => '09170000011',
        ]);

        $patientB = Patient::create([
            'user_id' => $clientB->id,
            'patient_type' => Patient::TYPE_STUDENT,
            'first_name' => 'Client',
            'middle_name' => null,
            'last_name' => 'B',
            'suffix' => null,
            'sex' => Patient::SEX_FEMALE,
            'birth_date' => '2002-02-02',
            'civil_status' => 'single',
            'contact_number' => '09170000002',
            'email' => 'clientb@uno.test',
            'address' => 'Address B',
            'department_or_course' => 'BSN',
            'student_or_employee_id' => '2026-B',
            'emergency_contact_name' => 'EC B',
            'emergency_contact_number' => '09170000022',
        ]);

        $visitB = ClinicVisit::create([
            'patient_id' => $patientB->id,
            'visit_date' => now()->toDateString(),
            'visit_time' => '09:00:00',
            'chief_complaint' => 'Headache',
            'assessment' => 'Initial assessment',
            'attended_by' => $clientB->id,
            'status' => ClinicVisit::STATUS_COMPLETED,
        ]);

        $certificateB = HealthCertificate::create([
            'patient_id' => $patientB->id,
            'visit_id' => $visitB->id,
            'requested_by' => $clientB->id,
            'certificate_type' => HealthCertificate::TYPE_HEALTH_CLEARANCE,
            'purpose' => 'School',
            'status' => HealthCertificate::STATUS_RELEASED,
            'is_downloadable' => true,
        ]);

        $referralB = Referral::create([
            'patient_id' => $patientB->id,
            'visit_id' => $visitB->id,
            'referred_to' => 'City Hospital',
            'reason' => 'Further evaluation',
            'referral_date' => now()->toDateString(),
            'status' => Referral::STATUS_PENDING,
            'created_by' => $clientB->id,
        ]);

        $requestB = ServiceRequest::create([
            'user_id' => $clientB->id,
            'patient_id' => $patientB->id,
            'request_type' => ServiceRequest::TYPE_CONSULTATION,
            'message' => 'Need checkup',
            'status' => ServiceRequest::STATUS_PENDING,
        ]);

        $this->actingAs($clientA)->get("/client/my-visits/{$visitB->id}")->assertNotFound();
        $this->actingAs($clientA)->get("/client/my-certificates/{$certificateB->id}")->assertNotFound();
        $this->actingAs($clientA)->get("/client/my-referrals/{$referralB->id}")->assertNotFound();
        $this->actingAs($clientA)->get("/client/requests/{$requestB->id}")->assertNotFound();
    }

    public function test_certificate_download_is_blocked_when_not_downloadable_even_if_released(): void
    {
        [, , $client] = $this->seedBasicUsers('client-download@uno.test');

        $patient = Patient::create([
            'user_id' => $client->id,
            'patient_type' => Patient::TYPE_STUDENT,
            'first_name' => 'Client',
            'middle_name' => null,
            'last_name' => 'Download',
            'suffix' => null,
            'sex' => Patient::SEX_MALE,
            'birth_date' => '2002-03-03',
            'civil_status' => 'single',
            'contact_number' => '09170000003',
            'email' => 'client-download@uno.test',
            'address' => 'Address C',
            'department_or_course' => 'BSE',
            'student_or_employee_id' => '2026-C',
            'emergency_contact_name' => 'EC C',
            'emergency_contact_number' => '09170000033',
        ]);

        $visit = ClinicVisit::create([
            'patient_id' => $patient->id,
            'visit_date' => now()->toDateString(),
            'visit_time' => '10:00:00',
            'chief_complaint' => 'Fever',
            'assessment' => 'Initial assessment',
            'attended_by' => $client->id,
            'status' => ClinicVisit::STATUS_COMPLETED,
        ]);

        $certificate = HealthCertificate::create([
            'patient_id' => $patient->id,
            'visit_id' => $visit->id,
            'requested_by' => $client->id,
            'certificate_type' => HealthCertificate::TYPE_HEALTH_CLEARANCE,
            'purpose' => 'Enrollment',
            'status' => HealthCertificate::STATUS_RELEASED,
            'is_downloadable' => false,
        ]);

        $this->actingAs($client)
            ->get("/client/my-certificates/{$certificate->id}/download")
            ->assertForbidden();
    }

    private function seedBasicUsers(string $clientEmail = 'client@uno.test'): array
    {
        $suffix = uniqid('', true);
        $adminRole = Role::firstOrCreate(['name' => Role::ADMIN], ['description' => 'Admin']);
        $staffRole = Role::firstOrCreate(['name' => Role::STAFF], ['description' => 'Staff']);
        $clientRole = Role::firstOrCreate(['name' => Role::CLIENT], ['description' => 'Client']);

        $admin = User::factory()->create([
            'email' => "admin+{$suffix}@uno.test",
            'role_id' => $adminRole->id,
            'status' => User::STATUS_ACTIVE,
        ]);
        $staff = User::factory()->create([
            'email' => "staff+{$suffix}@uno.test",
            'role_id' => $staffRole->id,
            'status' => User::STATUS_ACTIVE,
        ]);
        $client = User::factory()->create([
            'email' => $clientEmail,
            'role_id' => $clientRole->id,
            'status' => User::STATUS_ACTIVE,
        ]);

        return [$admin, $staff, $client];
    }
}

