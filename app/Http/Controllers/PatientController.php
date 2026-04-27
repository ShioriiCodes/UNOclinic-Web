<?php

namespace App\Http\Controllers;

use App\Http\Requests\PatientRequest;
use App\Models\Patient;
use App\Models\PatientConsent;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * PatientController
 *
 * Handles the full Patient Records CRUD for admin and staff areas.
 * The URL prefix (/admin or /staff) tells us which Blade folder to
 * render and which route group to build redirect URLs in, so the same
 * controller serves both roles without duplication.
 *
 * Route-level middleware (auth + admin|staff) gates access; admin-only
 * actions (destroy, user-link) also self-check via Request::is() /
 * $this->area().
 */
class PatientController extends Controller
{
    /* ------------------------------------------------------------------
     |  Area helpers
     | ------------------------------------------------------------------ */
    protected function area(Request $request): string
    {
        $segment = $request->segment(1);

        return in_array($segment, ['admin', 'staff'], true) ? $segment : 'staff';
    }

    protected function view(Request $request, string $action, array $data = []): View
    {
        $area = $this->area($request);

        return view("{$area}.patients.{$action}", array_merge([
            'area' => $area,
        ], $data));
    }

    protected function routeName(Request $request, string $suffix): string
    {
        return "{$this->area($request)}.patients.{$suffix}";
    }

    /* ------------------------------------------------------------------
     |  CRUD
     | ------------------------------------------------------------------ */
    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'type', 'sex']);

        $patients = Patient::query()
            ->search($filters['q'] ?? null)
            ->ofType($filters['type'] ?? null)
            ->ofSex($filters['sex'] ?? null)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(15)
            ->withQueryString();

        return $this->view($request, 'index', [
            'patients' => $patients,
            'filters'  => $filters,
            'counts'   => [
                'total'     => Patient::count(),
                'student'   => Patient::where('patient_type', Patient::TYPE_STUDENT)->count(),
                'faculty'   => Patient::where('patient_type', Patient::TYPE_FACULTY)->count(),
                'personnel' => Patient::where('patient_type', Patient::TYPE_PERSONNEL)->count(),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        return $this->view($request, 'create', [
            'patient'       => new Patient(),
            'linkableUsers' => $this->linkableUsers($request),
        ]);
    }

    public function store(PatientRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // Only admins may link a patient to a user account.
        if ($this->area($request) !== 'admin') {
            $data['user_id'] = null;
        }

        $data['created_by'] = $request->user()->id;
        $data['updated_by'] = $request->user()->id;

        // Pull consent fields off the payload — they belong to patient_consents,
        // not to the patients table itself.
        $consentAck  = (bool) ($data['consent_ack'] ?? false);
        $signedName  = $data['consent_signed_name'] ?? null;
        unset($data['consent_ack'], $data['consent_signed_name']);

        $patient = DB::transaction(function () use ($data, $consentAck, $signedName, $request) {
            $patient = Patient::create($data);

            if ($consentAck && $signedName) {
                PatientConsent::create([
                    'patient_id'   => $patient->id,
                    'consent_type' => PatientConsent::TYPE_STUDENT_HEALTH_RECORD,
                    'consent_text' => $this->studentHealthRecordConsentText(),
                    'signed_name'  => $signedName,
                    'signed_at'    => now(),
                    'status'       => PatientConsent::STATUS_ACKNOWLEDGED,
                    'recorded_by'  => $request->user()->id,
                ]);
            }

            return $patient;
        });

        return redirect()
            ->route($this->routeName($request, 'show'), $patient)
            ->with('status', 'Patient record created.');
    }

    public function show(Request $request, Patient $patient): View
    {
        $patient->loadMissing([
            'user.role', 'creator', 'updater',
            'parents', 'guardians',
            'medicalHistories.condition',
            'patientAllergies', 'medications', 'hospitalizations',
            'consents' => fn ($q) => $q->latest('signed_at'),
        ]);

        // Latest 10 visits — keeps the page snappy and matches the clinic's
        // "recent consultation history" workflow from the IT Client Form.
        $recentVisits = $patient->visits()
            ->with('attendant:id,name')
            ->orderByDesc('visit_date')
            ->orderByDesc('visit_time')
            ->limit(10)
            ->get();

        $recentReferrals = $patient->referrals()
            ->with('creator:id,name')
            ->orderByDesc('referral_date')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $recentMonitorings = $patient->healthMonitorings()
            ->with('recorder:id,name')
            ->orderByDesc('monitoring_date')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        // Recent Health Certificates (both IT Health Clearance and Medical
        // Certificate requests) so the patient profile has the certificate
        // history the clinic expects on file.
        $recentCertificates = $patient->healthCertificates()
            ->with(['approver:id,name', 'visit:id,visit_date'])
            ->latest('id')
            ->limit(10)
            ->get();

        // Master list for the "add medical history" mini-form.
        $medicalConditions = \App\Models\MedicalCondition::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name']);

        return $this->view($request, 'show', [
            'patient'            => $patient,
            'recentVisits'       => $recentVisits,
            'recentReferrals'    => $recentReferrals,
            'recentMonitorings'  => $recentMonitorings,
            'recentCertificates' => $recentCertificates,
            'medicalConditions'  => $medicalConditions,
        ]);
    }

    /**
     * Standalone printable Student Health Record page.
     * Restricted to admin/staff users.
     */
    public function printStudentHealthRecord(Request $request, Patient $patient): View
    {
        abort_unless($request->user()?->isAdmin() || $request->user()?->isStaff(), 403);

        $patient->loadMissing([
            'parents',
            'guardians',
            'medicalHistories.condition',
            'patientAllergies',
            'medications',
            'hospitalizations',
            'consents.recorder',
            'healthMonitorings' => fn ($q) => $q->with('recorder:id,name')->orderByDesc('monitoring_date')->orderByDesc('id'),
        ]);

        $medicalConditions = \App\Models\MedicalCondition::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        $settings = Setting::query()
            ->whereIn('setting_key', [
                'clinic_name',
                'campus_name',
            ])
            ->pluck('setting_value', 'setting_key');

        return view('prints.student-health-record', [
            'patient'           => $patient,
            'medicalConditions' => $medicalConditions,
            'settings'          => $settings,
        ]);
    }

    public function edit(Request $request, Patient $patient): View
    {
        return $this->view($request, 'edit', [
            'patient'       => $patient,
            'linkableUsers' => $this->linkableUsers($request, $patient),
        ]);
    }

    public function update(PatientRequest $request, Patient $patient): RedirectResponse
    {
        $data = $request->validated();

        if ($this->area($request) !== 'admin') {
            // Staff can edit clinical fields but can't reassign the linked
            // user account - keep whatever was there.
            unset($data['user_id']);
        }

        // Consent is captured on create; edit form does not collect it.
        unset($data['consent_ack'], $data['consent_signed_name']);

        $data['updated_by'] = $request->user()->id;

        $patient->update($data);

        return redirect()
            ->route($this->routeName($request, 'show'), $patient)
            ->with('status', 'Patient record updated.');
    }

    public function destroy(Request $request, Patient $patient): RedirectResponse
    {
        // Belt-and-suspenders: the route is already admin-gated, but we
        // double-check here to be defensive.
        abort_unless($request->user()?->isAdmin(), 403);

        $patient->delete();

        return redirect()
            ->route($this->routeName($request, 'index'))
            ->with('status', 'Patient record deleted.');
    }

    /* ------------------------------------------------------------------
     |  Helpers
     | ------------------------------------------------------------------ */

    /**
     * List of client users available to link to a patient record.
     * Only admin sees this field in the UI; staff never needs it.
     */
    protected function linkableUsers(Request $request, ?Patient $current = null)
    {
        if ($this->area($request) !== 'admin') {
            return collect();
        }

        $taken = Patient::query()
            ->whereNotNull('user_id')
            ->when($current, fn ($q) => $q->where('id', '!=', $current->id))
            ->pluck('user_id');

        return User::query()
            ->whereHas('role', fn ($q) => $q->where('name', Role::CLIENT))
            ->whereNotIn('id', $taken)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    /**
     * The canonical consent statement used when a patient acknowledges
     * the Student Health Record declaration on creation. Stored on the
     * patient_consents row so the exact wording is preserved in the
     * audit trail even if this copy is updated later.
     */
    protected function studentHealthRecordConsentText(): string
    {
        return 'I certify that the information I have provided in this Student Health Record '
             . 'is true and correct to the best of my knowledge. I give my consent to PSU Quezon '
             . 'Campus Medical Clinic to collect, store, and process my personal and health '
             . 'information for the purpose of medical evaluation, treatment, and record keeping, '
             . 'in accordance with the Data Privacy Act of 2012.';
    }
}
