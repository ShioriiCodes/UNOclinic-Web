<?php

namespace App\Http\Controllers;

use App\Http\Requests\LinkPatientRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

/**
 * UserManagementController
 *
 * Admin-only controller for provisioning and managing system accounts.
 * Routes are already gated by the `admin` middleware, but each action
 * re-asserts admin identity as a second line of defence.
 *
 * Scope:
 *   - List / search / filter users
 *   - Create staff (preset to staff role) and general users
 *   - View + edit user details
 *   - Toggle status (active <-> suspended) — prevents admin self-lockout
 *   - Link / unlink a client account to a patient record
 */
class UserManagementController extends Controller
{
    /* ------------------------------------------------------------------
     |  Index — paginated user list with filters
     | ------------------------------------------------------------------ */
    public function index(Request $request): View
    {
        $this->ensureAdmin($request);

        $filters = $request->only(['q', 'role', 'status', 'patient_link']);

        $users = User::query()
            ->with(['role:id,name', 'patient:id,user_id,first_name,last_name'])
            ->search($filters['q']              ?? null)
            ->ofRole($filters['role']           ?? null)
            ->ofStatus($filters['status']       ?? null)
            ->patientLinked($filters['patient_link'] ?? null)
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users'   => $users,
            'filters' => $filters,
            'roles'   => Role::orderBy('name')->get(['id', 'name']),
            'statuses'=> User::STATUS_LABELS,
        ]);
    }

    /* ------------------------------------------------------------------
     |  Create — generic user form
     | ------------------------------------------------------------------ */
    public function create(Request $request): View
    {
        $this->ensureAdmin($request);

        return view('admin.users.form', [
            'user'     => new User(['status' => User::STATUS_ACTIVE]),
            'roles'    => Role::orderBy('name')->get(['id', 'name']),
            'statuses' => User::STATUS_LABELS,
            'mode'     => 'create',
            'preset'   => null,
        ]);
    }

    /* ------------------------------------------------------------------
     |  Create Staff — shortcut form with role locked to `staff`
     | ------------------------------------------------------------------ */
    public function createStaff(Request $request): View
    {
        $this->ensureAdmin($request);

        $staffRole = Role::where('name', Role::STAFF)->firstOrFail(['id', 'name']);

        return view('admin.users.form', [
            'user'     => new User([
                'status'  => User::STATUS_ACTIVE,
                'role_id' => $staffRole->id,
            ]),
            'roles'    => Role::orderBy('name')->get(['id', 'name']),
            'statuses' => User::STATUS_LABELS,
            'mode'     => 'create',
            'preset'   => 'staff',
        ]);
    }

    /* ------------------------------------------------------------------
     |  Store — create a new account
     | ------------------------------------------------------------------ */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->ensureAdmin($request);

        $data = $request->validated();
        $data['created_by'] = $request->user()->id;

        $user = User::create($data);

        return redirect()
            ->route('admin.users.show', $user)
            ->with('status', 'User account created.');
    }

    /* ------------------------------------------------------------------
     |  Show — user details
     | ------------------------------------------------------------------ */
    public function show(Request $request, User $user): View
    {
        $this->ensureAdmin($request);

        $user->load(['role:id,name,description', 'creator:id,name', 'patient']);

        // For client users, offer the pool of patients that are either
        // unlinked or already linked to this same user (so the current
        // link stays selectable in the dropdown).
        $linkablePatients = collect();
        if ($user->isClient()) {
            $linkablePatients = Patient::query()
                ->where(function ($q) use ($user) {
                    $q->whereNull('user_id')->orWhere('user_id', $user->id);
                })
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->limit(500)
                ->get(['id', 'first_name', 'last_name', 'patient_type', 'student_or_employee_id', 'user_id']);
        }

        return view('admin.users.show', [
            'user'             => $user,
            'linkablePatients' => $linkablePatients,
        ]);
    }

    /* ------------------------------------------------------------------
     |  Edit — existing user form
     | ------------------------------------------------------------------ */
    public function edit(Request $request, User $user): View
    {
        $this->ensureAdmin($request);

        return view('admin.users.form', [
            'user'     => $user,
            'roles'    => Role::orderBy('name')->get(['id', 'name']),
            'statuses' => User::STATUS_LABELS,
            'mode'     => 'edit',
            'preset'   => null,
        ]);
    }

    /* ------------------------------------------------------------------
     |  Update — save edits
     | ------------------------------------------------------------------ */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->ensureAdmin($request);

        $data = Arr::only($request->validated(), [
            'name', 'email', 'contact_number', 'role_id', 'status',
        ]);

        // Password is only written when the admin typed a new one.
        $newPassword = $request->input('password');
        if (is_string($newPassword) && $newPassword !== '') {
            $data['password'] = $newPassword;
        }

        $user->update($data);

        return redirect()
            ->route('admin.users.show', $user)
            ->with('status', 'User account updated.');
    }

    /* ------------------------------------------------------------------
     |  Toggle status — flip active <-> suspended
     |
     |  Archived accounts must be restored via the edit form (intentionally
     |  not a single-click action since archiving is effectively a soft
     |  off-boarding).
     | ------------------------------------------------------------------ */
    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        $this->ensureAdmin($request);

        if ($request->user()->id === $user->id) {
            return back()->with('error', 'You cannot change your own account status.');
        }

        $next = $user->isActive() ? User::STATUS_SUSPENDED : User::STATUS_ACTIVE;
        $user->update(['status' => $next]);

        return back()->with('status', "Account marked {$next}.");
    }

    /* ------------------------------------------------------------------
     |  Link patient — associate / dissociate a client user with a
     |  patient record.
     | ------------------------------------------------------------------ */
    public function linkPatient(LinkPatientRequest $request, User $user): RedirectResponse
    {
        $this->ensureAdmin($request);

        if (! $user->isClient()) {
            return back()->with('error', 'Only client-role accounts can be linked to a patient record.');
        }

        $newPatientId = $request->input('patient_id');
        $currentPatient = $user->patient()->first();

        if ($newPatientId === null) {
            if ($currentPatient) {
                $currentPatient->update(['user_id' => null]);
            }
            return redirect()
                ->route('admin.users.show', $user)
                ->with('status', 'Patient record unlinked from this user.');
        }

        // Detach prior link if different record, then attach the new one.
        if ($currentPatient && (int) $currentPatient->id !== (int) $newPatientId) {
            $currentPatient->update(['user_id' => null]);
        }

        Patient::where('id', $newPatientId)->update(['user_id' => $user->id]);

        return redirect()
            ->route('admin.users.show', $user)
            ->with('status', 'Patient record linked to this user.');
    }

    /* ------------------------------------------------------------------
     |  Password reset preparation
     |
     |  Admin can trigger Laravel's standard reset-link email for any
     |  account. This keeps the module future-ready without introducing
     |  custom password-reset plumbing.
     | ------------------------------------------------------------------ */
    public function sendResetLink(Request $request, User $user): RedirectResponse
    {
        $this->ensureAdmin($request);

        $status = Password::broker()->sendResetLink([
            'email' => (string) $user->email,
        ]);

        if ($status !== Password::RESET_LINK_SENT) {
            return back()->with('error', __($status));
        }

        return back()->with('status', 'Password reset link sent to ' . $user->email . '.');
    }

    /* ------------------------------------------------------------------
     |  Guards
     | ------------------------------------------------------------------ */
    protected function ensureAdmin(Request $request): void
    {
        abort_unless(optional($request->user())->isAdmin(), 403, 'Admins only.');
    }
}
