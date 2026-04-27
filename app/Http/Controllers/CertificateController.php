<?php

namespace App\Http\Controllers;

use App\Http\Requests\HealthCertificateRequest;
use App\Models\ClinicVisit;
use App\Models\HealthCertificate;
use App\Models\Patient;
use App\Models\Setting;
use App\Support\CertificateFileStreamer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * CertificateController
 *
 * Full CRUD for the Health Certificates module shared by admin + staff.
 * Approval/release are admin-only actions — staff can author requests
 * but cannot "sign" them (matches the clinic's real workflow).
 *
 * The module handles every `certificate_type` — the PSU Quezon Campus
 * "IT Health Clearance" is one specific type here, deliberately kept
 * distinct from the legally-different Medical Certificate.
 */
class CertificateController extends Controller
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

        return view("{$area}.certificates.{$action}", array_merge([
            'area' => $area,
        ], $data));
    }

    protected function routeName(Request $request, string $suffix): string
    {
        return "{$this->area($request)}.certificates.{$suffix}";
    }

    /* ------------------------------------------------------------------
     |  CRUD
     | ------------------------------------------------------------------ */
    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'type', 'status', 'source', 'patient_id']);

        $certificates = HealthCertificate::query()
            ->with([
                'patient:id,first_name,middle_name,last_name,patient_type,student_or_employee_id',
                'approver:id,name',
                'requester:id,name',
            ])
            ->search($filters['q']           ?? null)
            ->ofType($filters['type']        ?? null)
            ->ofStatus($filters['status']    ?? null)
            ->ofSource($filters['source']    ?? null)
            ->forPatient($filters['patient_id'] ?? null)
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return $this->view($request, 'index', [
            'certificates'   => $certificates,
            'filters'        => $filters,
            'counts'         => [
                'total'     => HealthCertificate::count(),
                'pending'   => HealthCertificate::where('status', HealthCertificate::STATUS_PENDING)->count(),
                'approved'  => HealthCertificate::where('status', HealthCertificate::STATUS_APPROVED)->count(),
                'released'  => HealthCertificate::where('status', HealthCertificate::STATUS_RELEASED)->count(),
                'clearances'=> HealthCertificate::where('certificate_type', HealthCertificate::TYPE_HEALTH_CLEARANCE)->count(),
            ],
            'patientChoices' => $this->patientChoices(),
        ]);
    }

    public function create(Request $request): View
    {
        $prefillPatientId = (int) $request->query('patient_id');
        $prefillVisitId   = (int) $request->query('visit_id');
        $prefillType      = (string) $request->query('type', HealthCertificate::TYPE_HEALTH_CLEARANCE);
        $prefillSource    = (string) $request->query('source', '');
        $prefillEventDate = (string) $request->query('event_date', '');

        // Medical Certificates coming in without an explicit source default
        // to the "Referral for Medical Certificate" workflow, since that's
        // the canonical PSU paper form.
        $finalType = in_array($prefillType, HealthCertificate::TYPES, true)
            ? $prefillType
            : HealthCertificate::TYPE_HEALTH_CLEARANCE;

        $finalSource = in_array($prefillSource, HealthCertificate::SOURCES, true)
            ? $prefillSource
            : ($finalType === HealthCertificate::TYPE_MEDICAL_CERTIFICATE
                ? HealthCertificate::SOURCE_REFERRAL_FOR_MEDICAL_CERTIFICATE
                : HealthCertificate::SOURCE_WALK_IN);

        $certificate = new HealthCertificate([
            'patient_id'         => $prefillPatientId ?: null,
            'visit_id'           => $prefillVisitId ?: null,
            'certificate_type'   => $finalType,
            'request_source'     => $finalSource,
            'related_event_date' => $prefillEventDate ?: null,
            'status'             => HealthCertificate::STATUS_PENDING,
        ]);

        return $this->view($request, 'create', [
            'certificate'     => $certificate,
            'patients'        => $this->patientChoices(),
            'visitsByPatient' => $this->visitsByPatient($certificate->patient_id),
            'visitsAllMap'    => $this->visitsAllMap(),
        ]);
    }

    public function store(HealthCertificateRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // Staff can CREATE but cannot APPROVE — force-null any approval
        // fields submitted by non-admins.
        if ($this->area($request) !== 'admin') {
            $data['approved_by'] = null;
            $data['approved_at'] = null;
            $data['released_at'] = null;
            if ($data['status'] !== HealthCertificate::STATUS_PENDING
                && $data['status'] !== HealthCertificate::STATUS_REJECTED) {
                $data['status'] = HealthCertificate::STATUS_PENDING;
            }
        }

        $data['requested_by'] = $request->user()->id;

        $certificate = HealthCertificate::create($data);

        return redirect()
            ->route($this->routeName($request, 'show'), $certificate)
            ->with('status', 'Certificate request created.');
    }

    public function show(Request $request, HealthCertificate $certificate): View
    {
        $certificate->loadMissing([
            'patient.user.role',
            'visit.attendant',
            'requester',
            'approver',
            'downloadEnabledBy',
        ]);

        return $this->view($request, 'show', [
            'certificate' => $certificate,
        ]);
    }

    public function edit(Request $request, HealthCertificate $certificate): View
    {
        return $this->view($request, 'edit', [
            'certificate'     => $certificate,
            'patients'        => $this->patientChoices(),
            'visitsByPatient' => $this->visitsByPatient($certificate->patient_id),
            'visitsAllMap'    => $this->visitsAllMap(),
        ]);
    }

    public function update(HealthCertificateRequest $request, HealthCertificate $certificate): RedirectResponse
    {
        $data = $request->validated();

        if ($this->area($request) !== 'admin') {
            // Preserve whatever was already approved/released — staff
            // can't change approval metadata at all.
            unset($data['approved_by'], $data['approved_at'], $data['released_at']);

            // Staff is also not allowed to move the status into approved/released.
            if (! in_array($data['status'], [
                HealthCertificate::STATUS_PENDING,
                HealthCertificate::STATUS_REJECTED,
            ], true)) {
                $data['status'] = $certificate->status;
            }
        }

        $certificate->update($data);

        return redirect()
            ->route($this->routeName($request, 'show'), $certificate)
            ->with('status', 'Certificate updated.');
    }

    /* ------------------------------------------------------------------
     |  Workflow actions (admin-only)
     | ------------------------------------------------------------------ */

    public function approve(Request $request, HealthCertificate $certificate): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $certificate->update([
            'status'      => HealthCertificate::STATUS_APPROVED,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        $certificate->loadMissing('patient.user');
        $clientUserId = $certificate->patient?->user?->id;
        if ($clientUserId) {
            createNotification(
                $clientUserId,
                'Certificate approved',
                'Your ' . $certificate->certificate_type . ' has been approved.',
                route('client.certificates.show', $certificate),
                'certificate'
            );
        }

        return redirect()
            ->route($this->routeName($request, 'show'), $certificate)
            ->with('status', 'Certificate approved.');
    }

    public function reject(Request $request, HealthCertificate $certificate): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $remarks = $request->input('remarks');

        $certificate->update([
            'status'      => HealthCertificate::STATUS_REJECTED,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'remarks'     => $remarks ?: $certificate->remarks,
        ]);

        return redirect()
            ->route($this->routeName($request, 'show'), $certificate)
            ->with('status', 'Certificate rejected.');
    }

    public function release(Request $request, HealthCertificate $certificate): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        // Sanity: can only release an approved certificate.
        abort_unless(
            $certificate->status === HealthCertificate::STATUS_APPROVED,
            422,
            'Only approved certificates can be released.'
        );

        // "allow_download" is an optional flag submitted by the
        // "Release & Allow Download" button on the admin show page.
        // It must be a real POST field — a missing key means view-only.
        $allowDownload = $request->boolean('allow_download');

        $payload = [
            'status'      => HealthCertificate::STATUS_RELEASED,
            'released_at' => now(),
        ];

        if ($allowDownload) {
            $payload['is_downloadable']      = true;
            $payload['downloadable_at']      = now();
            $payload['download_enabled_by']  = $request->user()->id;
        }

        $certificate->update($payload);

        $msg = $allowDownload
            ? 'Certificate released and download allowed for the client.'
            : 'Certificate released (view-only for client).';

        return redirect()
            ->route($this->routeName($request, 'show'), $certificate)
            ->with('status', $msg);
    }

    /**
     * Explicitly enable client download on an already-released
     * certificate. Separate from release() so admins can gate downloads
     * after the fact without re-releasing.
     */
    public function enableDownload(Request $request, HealthCertificate $certificate): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        abort_unless(
            $certificate->status === HealthCertificate::STATUS_RELEASED,
            422,
            'Only released certificates can be made downloadable.'
        );

        $certificate->update([
            'is_downloadable'     => true,
            'downloadable_at'     => now(),
            'download_enabled_by' => $request->user()->id,
        ]);

        return redirect()
            ->route($this->routeName($request, 'show'), $certificate)
            ->with('status', 'Client download enabled for this certificate.');
    }

    /**
     * Revoke client download without changing release status.
     * Useful if an admin released early and then needs to pull the
     * download back (wrong file uploaded, wrong patient, etc.).
     */
    public function disableDownload(Request $request, HealthCertificate $certificate): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $certificate->update([
            'is_downloadable'     => false,
            // Intentionally keep downloadable_at + download_enabled_by
            // for audit: "who enabled it and when" is still useful even
            // after it was turned off. Admins can re-enable freely.
        ]);

        return redirect()
            ->route($this->routeName($request, 'show'), $certificate)
            ->with('status', 'Client download disabled for this certificate.');
    }

    /**
     * Admin internal download — bypasses the client-facing gate but
     * still requires admin role. When a real file_path exists on disk
     * we stream that; otherwise we render the print-ready HTML view
     * so admins always have a working artefact to hand to the client.
     */
    public function adminDownload(Request $request, HealthCertificate $certificate)
    {
        abort_unless($request->user()?->isAdmin(), 403);

        return CertificateFileStreamer::stream($certificate, internal: true);
    }

    /**
     * Standalone printable Health Clearance form.
     * Only admin/staff can access; clients are blocked by route + guard.
     */
    public function printHealthClearance(Request $request, HealthCertificate $certificate)
    {
        abort_unless($request->user()?->isAdmin() || $request->user()?->isStaff(), 403);

        $certificate->loadMissing([
            'patient',
            'visit',
            'approver.role',
        ]);

        if (! $certificate->isHealthClearance()) {
            return redirect()
                ->route($this->routeName($request, 'show'), $certificate)
                ->with('error', 'This print template is available only for Health Clearance certificates.');
        }

        $settings = Setting::query()
            ->whereIn('setting_key', [
                'authorized_signatory_name',
                'authorized_signatory_position',
                'authorized_signatory_license_no',
                'health_clearance_disclaimer',
            ])
            ->pluck('setting_value', 'setting_key');

        return view('prints.health-clearance', [
            'certificate' => $certificate,
            'settings'    => $settings,
        ]);
    }

    /**
     * Standalone printable "Referral for Medical Certificate" form.
     * Restricted to medical-certificate referrals only.
     */
    public function printReferralMedicalCertificate(Request $request, HealthCertificate $certificate)
    {
        abort_unless($request->user()?->isAdmin() || $request->user()?->isStaff(), 403);

        $certificate->loadMissing([
            'patient',
            'visit',
            'approver.role',
        ]);

        $validSources = [
            HealthCertificate::SOURCE_REFERRAL_FOR_MEDICAL_CERTIFICATE,
            'referral_form',
        ];

        $isValidType = $certificate->certificate_type === HealthCertificate::TYPE_MEDICAL_CERTIFICATE;
        $isValidSource = in_array((string) $certificate->request_source, $validSources, true);

        if (! $isValidType || ! $isValidSource) {
            return redirect()
                ->route($this->routeName($request, 'show'), $certificate)
                ->with('error', 'This print template is only available for Referral for Medical Certificate records.');
        }

        $settings = Setting::query()
            ->whereIn('setting_key', [
                'authorized_signatory_name',
                'authorized_signatory_position',
                'authorized_signatory_license_no',
            ])
            ->pluck('setting_value', 'setting_key');

        return view('prints.referral-medical-certificate', [
            'certificate' => $certificate,
            'settings'    => $settings,
        ]);
    }

    /* ------------------------------------------------------------------
     |  Choice providers
     | ------------------------------------------------------------------ */

    protected function patientChoices()
    {
        return Patient::query()
            ->select(['id', 'first_name', 'middle_name', 'last_name', 'student_or_employee_id', 'patient_type', 'department_or_course'])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->map(function (Patient $p) {
                $label = $p->last_name . ', ' . $p->first_name;
                if ($p->student_or_employee_id) {
                    $label .= ' — ' . $p->student_or_employee_id;
                }
                return (object) [
                    'id'    => $p->id,
                    'label' => $label,
                ];
            });
    }

    /**
     * Recent visits for the currently-selected patient, used in the
     * "Linked clinic visit" select. Empty collection when no patient
     * is chosen yet.
     */
    protected function visitsByPatient(?int $patientId)
    {
        if (! $patientId) {
            return collect();
        }

        return ClinicVisit::query()
            ->where('patient_id', $patientId)
            ->orderByDesc('visit_date')
            ->orderByDesc('visit_time')
            ->limit(10)
            ->get(['id', 'visit_date', 'visit_time', 'chief_complaint']);
    }

    /**
     * Compact map of {patient_id: [{id, label}]} used by the inline JS
     * on the certificate form to swap the "linked visit" dropdown when
     * the user picks a different patient — no page reload, no AJAX.
     *
     * Capped at the 10 most recent visits per patient so the embedded
     * JSON stays small even with hundreds of patients.
     */
    protected function visitsAllMap(): array
    {
        // One query, grouped in PHP — simpler and portable across MySQL
        // versions than window functions.
        $rows = ClinicVisit::query()
            ->orderBy('patient_id')
            ->orderByDesc('visit_date')
            ->orderByDesc('visit_time')
            ->get(['id', 'patient_id', 'visit_date', 'visit_time', 'chief_complaint']);

        $map = [];
        foreach ($rows as $v) {
            $pid = $v->patient_id;
            if (! isset($map[$pid])) {
                $map[$pid] = [];
            }
            if (count($map[$pid]) >= 10) {
                continue; // per-patient cap
            }
            $date = optional($v->visit_date)->format('M j, Y') ?: '—';
            $chief = (string) $v->chief_complaint;
            $short = mb_strlen($chief) > 50 ? mb_substr($chief, 0, 49) . '…' : $chief;
            $map[$pid][] = [
                'id'    => $v->id,
                'label' => $date . ' — ' . ($short !== '' ? $short : 'No complaint recorded'),
            ];
        }

        return $map;
    }
}
