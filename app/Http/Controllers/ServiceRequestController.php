<?php

namespace App\Http\Controllers;

use App\Http\Requests\ServiceRequestProcessRequest;
use App\Models\HealthCertificate;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * ServiceRequestController
 *
 * Shared by admin + staff. Handles inbox of client-initiated service
 * requests, status transitions, remarks, and conversion into the
 * existing Clinic Visits / Health Certificates modules.
 *
 * Conversion is INTENTIONALLY a redirect (with prefills) into the
 * existing module's create page — not an automatic insert. This keeps
 * the clinic in full control of every official record and reuses the
 * already-validated creation flow.
 */
class ServiceRequestController extends Controller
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

        return view("{$area}.service-requests.{$action}", array_merge([
            'area' => $area,
        ], $data));
    }

    protected function routeName(Request $request, string $suffix): string
    {
        return "{$this->area($request)}.requests.{$suffix}";
    }

    /* ------------------------------------------------------------------
     |  CRUD (no create/store here — clients submit, staff process)
     | ------------------------------------------------------------------ */
    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'type', 'status', 'user_id', 'date']);

        $requests = ServiceRequest::query()
            ->with([
                'user:id,name,email',
                'patient:id,first_name,middle_name,last_name,patient_type,student_or_employee_id',
                'handler:id,name',
            ])
            ->search($filters['q']      ?? null)
            ->ofType($filters['type']   ?? null)
            ->ofStatus($filters['status'] ?? null)
            ->forUser($filters['user_id'] ?? null)
            ->onDate($filters['date']   ?? null)
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return $this->view($request, 'index', [
            'requests'       => $requests,
            'filters'        => $filters,
            'counts'         => [
                'total'        => ServiceRequest::count(),
                'pending'      => ServiceRequest::where('status', ServiceRequest::STATUS_PENDING)->count(),
                'under_review' => ServiceRequest::where('status', ServiceRequest::STATUS_UNDER_REVIEW)->count(),
                'in_progress'  => ServiceRequest::where('status', ServiceRequest::STATUS_IN_PROGRESS)->count(),
                'completed'    => ServiceRequest::where('status', ServiceRequest::STATUS_COMPLETED)->count(),
            ],
            'requesterChoices' => $this->requesterChoices(),
        ]);
    }

    public function show(Request $request, ServiceRequest $serviceRequest): View
    {
        $serviceRequest->loadMissing([
            'user:id,name,email',
            'patient',
            'handler:id,name',
        ]);

        return $this->view($request, 'show', [
            'serviceRequest' => $serviceRequest,
        ]);
    }

    public function edit(Request $request, ServiceRequest $serviceRequest): View
    {
        $serviceRequest->loadMissing(['user:id,name,email', 'patient', 'handler:id,name']);

        return $this->view($request, 'edit', [
            'serviceRequest' => $serviceRequest,
        ]);
    }

    /**
     * Update processing metadata — remarks + status.
     * Content submitted by the client (type/subject/purpose/message/
     * dates) is deliberately not editable here.
     */
    public function update(ServiceRequestProcessRequest $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $data = $request->validated();

        $payload = [
            'status'        => $data['status'],
            'admin_remarks' => $data['admin_remarks'] ?? null,
        ];

        $this->stampHandled($payload, $request->user(), $serviceRequest);

        $serviceRequest->update($payload);

        return redirect()
            ->route($this->routeName($request, 'show'), $serviceRequest)
            ->with('status', 'Service request updated.');
    }

    /* ------------------------------------------------------------------
     |  Workflow transitions (admin + staff)
     | ------------------------------------------------------------------ */
    public function approve(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        return $this->transitionTo($request, $serviceRequest, ServiceRequest::STATUS_APPROVED, 'Service request approved.');
    }

    public function reject(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $request->validate([
            'admin_remarks' => ['nullable', 'string', 'max:2000'],
        ]);

        $payload = [
            'status'        => ServiceRequest::STATUS_REJECTED,
            'admin_remarks' => $request->input('admin_remarks', $serviceRequest->admin_remarks),
        ];
        $this->stampHandled($payload, $request->user(), $serviceRequest);

        $serviceRequest->update($payload);

        return redirect()
            ->route($this->routeName($request, 'show'), $serviceRequest)
            ->with('status', 'Service request rejected.');
    }

    public function markInProgress(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        return $this->transitionTo($request, $serviceRequest, ServiceRequest::STATUS_IN_PROGRESS, 'Marked in progress.');
    }

    public function markCompleted(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        return $this->transitionTo($request, $serviceRequest, ServiceRequest::STATUS_COMPLETED, 'Service request completed.', allowTerminal: true);
    }

    /* ------------------------------------------------------------------
     |  Conversions — redirect to existing modules with prefills.
     |  The official record is ONLY created after the admin/staff
     |  submits the normal create form in the target module, which
     |  keeps all validation, ownership, and RBAC rules intact.
     | ------------------------------------------------------------------ */

    /**
     * Convert a consultation request into a clinic visit by redirecting
     * to the visits.create page with patient_id prefilled. The request
     * itself is marked in_progress so the admin can later "complete" it.
     */
    public function convertToVisit(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $this->ensureCanManage($request);

        abort_unless(
            $serviceRequest->canConvertToVisit(),
            422,
            'This request cannot be converted to a clinic visit.'
        );

        $this->markInProgressInline($serviceRequest, $request->user(), 'Opened clinic visit from request.');

        return redirect()->route(
            $this->area($request) . '.visits.create',
            array_filter([
                'patient_id' => $serviceRequest->patient_id,
                'service_request_id' => $serviceRequest->id,
            ])
        )->with('status', 'Request opened — finish creating the clinic visit.');
    }

    /**
     * Convert a health-clearance or medical-certificate request into a
     * Health Certificate draft by redirecting to certificates.create.
     */
    public function convertToCertificate(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $this->ensureCanManage($request);

        abort_unless(
            $serviceRequest->canConvertToCertificate(),
            422,
            'This request cannot be converted to a health certificate.'
        );

        $type = $serviceRequest->request_type === ServiceRequest::TYPE_MEDICAL_CERTIFICATE
            ? HealthCertificate::TYPE_MEDICAL_CERTIFICATE
            : HealthCertificate::TYPE_HEALTH_CLEARANCE;

        $this->markInProgressInline($serviceRequest, $request->user(), 'Opened certificate from request.');

        return redirect()->route(
            $this->area($request) . '.certificates.create',
            array_filter([
                'patient_id'         => $serviceRequest->patient_id,
                'type'               => $type,
                'event_date'         => optional($serviceRequest->related_event_date)->toDateString(),
                'service_request_id' => $serviceRequest->id,
            ])
        )->with('status', 'Request opened — finish creating the certificate.');
    }

    /* ------------------------------------------------------------------
     |  Guards + helpers
     | ------------------------------------------------------------------ */
    protected function ensureCanManage(Request $request): void
    {
        $user = $request->user();
        abort_unless(
            $user !== null && ($user->isAdmin() || $user->isStaff()),
            403
        );
    }

    /** Shared shape for status-only transitions that keep remarks intact. */
    protected function transitionTo(
        Request $request,
        ServiceRequest $serviceRequest,
        string $target,
        string $flash,
        bool $allowTerminal = false
    ): RedirectResponse {
        $this->ensureCanManage($request);

        if (! $allowTerminal && ! $serviceRequest->isOpen()) {
            abort(422, 'This request is already in a terminal state.');
        }

        $payload = ['status' => $target];
        $this->stampHandled($payload, $request->user(), $serviceRequest);

        $serviceRequest->update($payload);

        return redirect()
            ->route($this->routeName($request, 'show'), $serviceRequest)
            ->with('status', $flash);
    }

    /** Internal: flip to in_progress before redirecting to a conversion form. */
    protected function markInProgressInline(ServiceRequest $serviceRequest, User $actor, string $note): void
    {
        $payload = [
            'status' => ServiceRequest::STATUS_IN_PROGRESS,
        ];

        if (blank($serviceRequest->admin_remarks)) {
            $payload['admin_remarks'] = $note;
        }

        $this->stampHandled($payload, $actor, $serviceRequest);

        $serviceRequest->update($payload);
    }

    /** Record who handled the request + when, preserving existing stamp if already set by the same user today. */
    protected function stampHandled(array &$payload, ?User $user, ServiceRequest $existing): void
    {
        if (! $user) {
            return;
        }

        $payload['handled_by'] = $user->id;
        $payload['handled_at'] = now();
    }

    /* ------------------------------------------------------------------
     |  Choice providers
     | ------------------------------------------------------------------ */
    protected function requesterChoices()
    {
        return User::query()
            ->whereHas('role', fn ($q) => $q->where('name', 'client'))
            ->whereHas('serviceRequests')
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(fn (User $u) => (object) [
                'id'    => $u->id,
                'label' => $u->name . ($u->email ? ' — ' . $u->email : ''),
            ]);
    }
}
