<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClientServiceRequestRequest;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * ClientServiceRequestController
 *
 * Client-facing endpoints for the Service Requests module. Clients can:
 *   - list their own requests
 *   - open a "new request" form
 *   - submit a new request
 *   - view the status/details of one of their own requests
 *
 * Clients CANNOT edit, approve, reject, release, or convert a request
 * — every one of those is admin/staff-only and lives on the other
 * controller. Ownership is enforced here on every read.
 */
class ClientServiceRequestController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $request->only(['status', 'type', 'q']);

        $serviceRequests = ServiceRequest::query()
            ->with(['handler:id,name'])
            ->where('user_id', $user->id)
            ->search($filters['q'] ?? null)
            ->ofStatus($filters['status'] ?? null)
            ->ofType($filters['type'] ?? null)
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('client.service-requests.index', [
            'serviceRequests' => $serviceRequests,
            'patient'         => $user->patient()->first(),
            'filters'         => $filters,
        ]);
    }

    public function create(Request $request): View
    {
        $user     = $request->user();
        $patient  = $user->patient()->first();

        $prefillType = (string) $request->query('type', '');
        $initialType = in_array($prefillType, ServiceRequest::TYPES, true)
            ? $prefillType
            : null;

        $draft = new ServiceRequest([
            'request_type' => $initialType,
        ]);

        return view('client.service-requests.create', [
            'serviceRequest' => $draft,
            'patient'        => $patient,
        ]);
    }

    public function store(ClientServiceRequestRequest $request): RedirectResponse
    {
        $user    = $request->user();
        $patient = $user->patient()->first();

        $data = $request->validated();
        $data['user_id']    = $user->id;
        $data['patient_id'] = $patient?->id;
        $data['status']     = ServiceRequest::STATUS_PENDING;

        $serviceRequest = ServiceRequest::create($data);

        $adminAndStaff = User::query()
            ->whereHas('role', fn ($q) => $q->whereIn('name', [Role::ADMIN, Role::STAFF]))
            ->get(['id']);

        foreach ($adminAndStaff as $recipient) {
            $routeName = $recipient->isAdmin() ? 'admin.requests.show' : 'staff.requests.show';

            createNotification(
                $recipient->id,
                'New service request received',
                ($user->name ?? 'A client') . ' submitted a ' . $serviceRequest->request_type . ' request.',
                route($routeName, $serviceRequest),
                'request'
            );
        }

        return redirect()
            ->route('client.requests.show', $serviceRequest)
            ->with('status', 'Your request has been submitted. The clinic will review it shortly.');
    }

    public function show(Request $request, ServiceRequest $serviceRequest): View
    {
        $this->ensureOwnedByClient($request, $serviceRequest);

        $serviceRequest->loadMissing(['handler:id,name', 'patient']);

        return view('client.service-requests.show', [
            'serviceRequest' => $serviceRequest,
        ]);
    }

    /* ------------------------------------------------------------------
     |  Guards
     | ------------------------------------------------------------------ */

    /**
     * 404 (not 403) on a non-owner so we never confirm existence to
     * someone who shouldn't see the record.
     */
    protected function ensureOwnedByClient(Request $request, ServiceRequest $serviceRequest): void
    {
        abort_unless(
            $serviceRequest->isOwnedBy($request->user()),
            404
        );
    }
}
