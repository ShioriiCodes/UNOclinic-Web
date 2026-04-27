<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClinicVisitRequest;
use App\Models\ClinicVisit;
use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * VisitController
 *
 * Full CRUD for the Clinic Visits module shared by admin and staff areas.
 * Like PatientController, we detect the area from the URL prefix so the
 * same controller renders {admin|staff}.visits.* views.
 *
 * Route-level middleware (auth + admin|staff) gates access; the client
 * self-view lives in Client\ClientVisitController instead.
 */
class VisitController extends Controller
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

        return view("{$area}.visits.{$action}", array_merge([
            'area' => $area,
        ], $data));
    }

    protected function routeName(Request $request, string $suffix): string
    {
        return "{$this->area($request)}.visits.{$suffix}";
    }

    /* ------------------------------------------------------------------
     |  CRUD
     | ------------------------------------------------------------------ */
    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'status', 'date', 'patient_id', 'attended_by']);

        $visits = ClinicVisit::query()
            ->with(['patient:id,first_name,middle_name,last_name,patient_type,student_or_employee_id',
                    'attendant:id,name'])
            ->search($filters['q']             ?? null)
            ->ofStatus($filters['status']      ?? null)
            ->onDate($filters['date']          ?? null)
            ->forPatient($filters['patient_id'] ?? null)
            ->attendedBy($filters['attended_by'] ?? null)
            ->orderByDesc('visit_date')
            ->orderByDesc('visit_time')
            ->paginate(15)
            ->withQueryString();

        return $this->view($request, 'index', [
            'visits'  => $visits,
            'filters' => $filters,
            'counts'  => [
                'total'     => ClinicVisit::count(),
                'today'     => ClinicVisit::whereDate('visit_date', today())->count(),
                'pending'   => ClinicVisit::where('status', ClinicVisit::STATUS_PENDING)->count(),
                'completed' => ClinicVisit::where('status', ClinicVisit::STATUS_COMPLETED)->count(),
            ],
            'staffChoices'   => $this->staffChoices(),
            'patientChoices' => $this->patientChoices(),
        ]);
    }

    public function create(Request $request): View
    {
        // Prefill patient when coming from the patient show page:
        //   /{area}/visits/create?patient_id=123
        $prefillPatientId = (int) $request->query('patient_id');

        $visit = new ClinicVisit([
            'visit_date'  => now()->toDateString(),
            'visit_time'  => now()->format('H:i'),
            'status'      => ClinicVisit::STATUS_COMPLETED,
            'attended_by' => $request->user()?->id,
            'patient_id'  => $prefillPatientId ?: null,
        ]);

        return $this->view($request, 'create', [
            'visit'        => $visit,
            'patients'     => $this->patientChoices(),
            'staffChoices' => $this->staffChoices(),
        ]);
    }

    public function store(ClinicVisitRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // If attended_by wasn't provided, assume the current user.
        if (empty($data['attended_by'])) {
            $data['attended_by'] = $request->user()->id;
        }

        $visit = ClinicVisit::create($data);

        return redirect()
            ->route($this->routeName($request, 'show'), $visit)
            ->with('status', 'Clinic visit recorded.');
    }

    public function show(Request $request, ClinicVisit $visit): View
    {
        $visit->loadMissing([
            'patient.user.role',
            'attendant',
        ]);

        return $this->view($request, 'show', [
            'visit' => $visit,
        ]);
    }

    public function edit(Request $request, ClinicVisit $visit): View
    {
        return $this->view($request, 'edit', [
            'visit'        => $visit,
            'patients'     => $this->patientChoices($visit->patient_id),
            'staffChoices' => $this->staffChoices(),
        ]);
    }

    public function update(ClinicVisitRequest $request, ClinicVisit $visit): RedirectResponse
    {
        $data = $request->validated();

        if (empty($data['attended_by'])) {
            $data['attended_by'] = $visit->attended_by ?? $request->user()->id;
        }

        $visit->update($data);

        return redirect()
            ->route($this->routeName($request, 'show'), $visit)
            ->with('status', 'Clinic visit updated.');
    }

    /**
     * Standalone printable "IT Client Form / Clinic Visit Form" page.
     * Exposed only in admin/staff route groups and guarded again here.
     */
    public function printClientForm(Request $request, int $visitId): View
    {
        abort_unless($request->user()?->isAdmin() || $request->user()?->isStaff(), 403);

        $visit = ClinicVisit::query()
            ->with([
                'patient',
                'attendant.role',
            ])
            ->findOrFail($visitId);

        return view('prints.client-form', [
            'visit' => $visit,
        ]);
    }

    /* ------------------------------------------------------------------
     |  Choice providers
     | ------------------------------------------------------------------ */

    /**
     * Trim patient list for the <select> in create/edit forms.
     * Returns id + computed label ("Last, First (ID)") so the form stays
     * readable without loading entire records.
     */
    protected function patientChoices(?int $ensureId = null)
    {
        return Patient::query()
            ->select([
                'id', 'first_name', 'middle_name', 'last_name',
                'student_or_employee_id', 'patient_type',
                'sex', 'birth_date', 'address', 'department_or_course',
            ])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->map(function (Patient $p) {
                $label = $p->last_name . ', ' . $p->first_name;
                if ($p->student_or_employee_id) {
                    $label .= ' — ' . $p->student_or_employee_id;
                }
                return (object) [
                    'id'       => $p->id,
                    'label'    => $label,
                    'type'     => $p->patient_type,
                    'initials' => $p->initials ?: '?',
                    'name'     => $p->full_name,
                    'age'      => $p->age,
                    'sex'      => $p->sex ? ucfirst($p->sex) : null,
                    'address'  => $p->address,
                    'program'  => $p->department_or_course,
                ];
            });
    }

    /** Admin + staff users only — clients can't be "attending" anyone. */
    protected function staffChoices()
    {
        return User::query()
            ->whereHas('role', fn ($q) => $q->whereIn('name', [Role::ADMIN, Role::STAFF]))
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}
