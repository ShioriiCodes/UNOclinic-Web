<?php

namespace App\Http\Controllers;

use App\Http\Requests\PatientRequest;
use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        $patient = Patient::create($data);

        return redirect()
            ->route($this->routeName($request, 'show'), $patient)
            ->with('status', 'Patient record created.');
    }

    public function show(Request $request, Patient $patient): View
    {
        return $this->view($request, 'show', [
            'patient' => $patient->loadMissing(['user.role', 'creator', 'updater']),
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
}
