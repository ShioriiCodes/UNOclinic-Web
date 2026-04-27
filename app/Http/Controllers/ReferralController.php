<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReferralRequest;
use App\Models\ClinicVisit;
use App\Models\Patient;
use App\Models\Referral;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * ReferralController
 *
 * Shared by admin + staff. Maps the PSU Quezon Campus "IT Referral for
 * Further Medical Management" paper form to the referrals table:
 *   - patient identity ................. from $patient
 *   - vitals + consultation details .... from $visit (linked clinic visit)
 *   - referral-specific fields ......... stored on referrals.*
 */
class ReferralController extends Controller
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

        return view("{$area}.referrals.{$action}", array_merge([
            'area' => $area,
        ], $data));
    }

    protected function routeName(Request $request, string $suffix): string
    {
        return "{$this->area($request)}.referrals.{$suffix}";
    }

    /* ------------------------------------------------------------------
     |  CRUD
     | ------------------------------------------------------------------ */
    public function index(Request $request): View
    {
        $filters = $request->only([
            'q', 'status', 'date', 'patient_id', 'referred_to', 'follow_up_date',
        ]);

        $referrals = Referral::query()
            ->with([
                'patient:id,first_name,middle_name,last_name,patient_type,student_or_employee_id',
                'visit:id,visit_date',
                'creator:id,name',
            ])
            ->search($filters['q']                 ?? null)
            ->ofStatus($filters['status']          ?? null)
            ->onDate($filters['date']              ?? null)
            ->onFollowUpDate($filters['follow_up_date'] ?? null)
            ->forPatient($filters['patient_id']    ?? null)
            ->referredTo($filters['referred_to']   ?? null)
            ->orderByDesc('referral_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return $this->view($request, 'index', [
            'referrals'      => $referrals,
            'filters'        => $filters,
            'counts'         => [
                'total'        => Referral::count(),
                'pending'      => Referral::where('status', Referral::STATUS_PENDING)->count(),
                'scheduled'    => Referral::where('status', Referral::STATUS_SCHEDULED)->count(),
                'for_followup' => Referral::where('status', Referral::STATUS_FOR_FOLLOWUP)->count(),
                'completed'    => Referral::where('status', Referral::STATUS_COMPLETED)->count(),
            ],
            'patientChoices' => $this->patientChoices(),
        ]);
    }

    public function create(Request $request): View
    {
        $prefillPatientId = (int) $request->query('patient_id');
        $prefillVisitId   = (int) $request->query('visit_id');

        $referral = new Referral([
            'patient_id'    => $prefillPatientId ?: null,
            'visit_id'      => $prefillVisitId ?: null,
            'status'        => Referral::STATUS_PENDING,
            'referral_date' => now()->toDateString(),
        ]);

        return $this->view($request, 'create', [
            'referral'        => $referral,
            'patients'        => $this->patientChoices(),
            'visitsByPatient' => $this->visitsByPatient($referral->patient_id),
        ]);
    }

    public function store(ReferralRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = $request->user()->id;

        $referral = Referral::create($data);
        $referral->loadMissing('patient.user');

        $clientUserId = $referral->patient?->user?->id;
        if ($clientUserId) {
            createNotification(
                $clientUserId,
                'New referral created',
                'A referral record was created for your clinic account.',
                route('client.referrals.show', $referral),
                'referral'
            );
        }

        return redirect()
            ->route($this->routeName($request, 'show'), $referral)
            ->with('status', 'Referral created.');
    }

    public function show(Request $request, Referral $referral): View
    {
        $referral->loadMissing([
            'patient.user.role',
            'visit.attendant',
            'creator',
        ]);

        return $this->view($request, 'show', [
            'referral' => $referral,
        ]);
    }

    public function edit(Request $request, Referral $referral): View
    {
        return $this->view($request, 'edit', [
            'referral'        => $referral,
            'patients'        => $this->patientChoices(),
            'visitsByPatient' => $this->visitsByPatient($referral->patient_id),
        ]);
    }

    public function update(ReferralRequest $request, Referral $referral): RedirectResponse
    {
        $referral->update($request->validated());

        return redirect()
            ->route($this->routeName($request, 'show'), $referral)
            ->with('status', 'Referral updated.');
    }

    /**
     * Standalone printable referral document for admin/staff use.
     */
    public function printReferralMedical(Request $request, Referral $referral): View
    {
        $this->ensureCanManage($request);

        $referral->loadMissing([
            'patient',
            'visit.attendant',
            'creator.role',
        ]);

        $settings = Setting::query()
            ->whereIn('setting_key', [
                'authorized_signatory_name',
                'authorized_signatory_position',
                'authorized_signatory_license_no',
            ])
            ->pluck('setting_value', 'setting_key');

        return view('prints.referral-medical', [
            'referral' => $referral,
            'settings' => $settings,
        ]);
    }

    /* ------------------------------------------------------------------
     |  Workflow actions (admin + staff)
     | ------------------------------------------------------------------ */

    /**
     * One-click "Mark Completed" from the show page or the list.
     * Only open referrals (not already completed/cancelled) can be
     * closed out; anything else returns 422.
     */
    public function markCompleted(Request $request, Referral $referral): RedirectResponse
    {
        $this->ensureCanManage($request);

        abort_unless(
            $referral->isOpen(),
            422,
            'Only open referrals can be marked completed.'
        );

        $referral->update([
            'status' => Referral::STATUS_COMPLETED,
        ]);

        return redirect()
            ->route($this->routeName($request, 'show'), $referral)
            ->with('status', 'Referral marked as completed.');
    }

    /**
     * "Update Follow-up" action. Sets the referral to the for-follow-up
     * state and stores the follow-up date the staff/admin submitted.
     * Follow-up date must not be before the referral date.
     */
    public function markForFollowUp(Request $request, Referral $referral): RedirectResponse
    {
        $this->ensureCanManage($request);

        $data = $request->validate([
            'follow_up_date' => [
                'required', 'date',
                'after_or_equal:' . optional($referral->referral_date)->toDateString(),
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'follow_up_date.after_or_equal' => 'Follow-up date cannot be before the referral date.',
        ]);

        abort_unless(
            $referral->isOpen(),
            422,
            'Completed or cancelled referrals cannot be reopened for follow-up.'
        );

        $referral->update([
            'status'         => Referral::STATUS_FOR_FOLLOWUP,
            'follow_up_date' => $data['follow_up_date'],
            'notes'          => $data['notes'] ?? $referral->notes,
        ]);

        return redirect()
            ->route($this->routeName($request, 'show'), $referral)
            ->with('status', 'Follow-up scheduled.');
    }

    /* ------------------------------------------------------------------
     |  Guards
     | ------------------------------------------------------------------ */

    /**
     * Admin + staff can transition referral statuses. Clients can't
     * reach this controller at all (separate client controller), but
     * we keep a hard backend check here anyway.
     */
    protected function ensureCanManage(Request $request): void
    {
        $user = $request->user();
        abort_unless(
            $user !== null && ($user->isAdmin() || $user->isStaff()),
            403
        );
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
}
