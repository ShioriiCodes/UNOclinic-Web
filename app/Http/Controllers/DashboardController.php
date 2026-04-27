<?php

namespace App\Http\Controllers;

use App\Models\ClinicVisit;
use App\Models\HealthCertificate;
use App\Models\Notification;
use App\Models\Referral;
use App\Models\ServiceRequest;
use Illuminate\Http\Request;

/**
 * DashboardController
 *
 * Picks the right dashboard view per role and supplies structured
 * placeholder data that the UI partials render. Replace the placeholder
 * helpers (adminData / staffData / clientData) with real repository/query
 * calls once the backend features are implemented - the shape they return
 * is the contract the dashboard views depend on.
 */
class DashboardController extends Controller
{
    public function redirect(Request $request)
    {
        $user = $request->user();

        return match (true) {
            $user->isAdmin()  => redirect()->route('admin.dashboard'),
            $user->isStaff()  => redirect()->route('staff.dashboard'),
            $user->isClient() => redirect()->route('client.dashboard'),
            default           => redirect()->route('profile.edit'),
        };
    }

    public function admin(Request $request)
    {
        return view('admin.dashboard', $this->adminData($request));
    }

    public function staff(Request $request)
    {
        return view('staff.dashboard', $this->staffData($request));
    }

    public function client(Request $request)
    {
        return view('client.dashboard', $this->clientData($request));
    }

    /* -------------------------------------------------------------------
     |  Placeholder data providers
     |  Shape is stable - swap internals for real queries later.
     | ------------------------------------------------------------------- */

    private function adminData(Request $request): array
    {
        $user = $request->user();
        [$notifications, $unreadCount] = $this->notificationDataFor($user?->id);

        return [
            'headline' => 'Welcome back, ' . ($user?->name ?? 'Administrator') . '.',
            'subtext'  => 'Monitor clinic operations, approvals, and inventory at a glance.',
            'stats' => [
                ['label' => 'Total patients',       'value' => '128', 'icon' => 'patients',     'tone' => 'primary', 'delta' => '+6 this week',  'trend' => 'up'],
                ['label' => "Today's visits",       'value' => '14',  'icon' => 'visits',       'tone' => 'accent',  'delta' => '+3 vs. yesterday', 'trend' => 'up'],
                ['label' => 'Pending certificates', 'value' => '5',   'icon' => 'certificates', 'tone' => 'warning', 'delta' => 'Awaiting approval', 'trend' => 'flat'],
                ['label' => 'Low-stock items',      'value' => '3',   'icon' => 'inventory',    'tone' => 'danger',  'delta' => 'Restock needed', 'trend' => 'down'],
            ],
            'actions' => [
                ['title' => 'Add patient',        'hint' => 'Create a new patient record',       'icon' => 'patient-add', 'tone' => 'primary', 'href' => route('admin.patients.create')],
                ['title' => 'Record a visit',     'hint' => 'Log a new clinic visit',            'icon' => 'visit-add',   'tone' => 'accent',  'href' => route('admin.visits.create')],
                ['title' => 'Approve certificate','hint' => 'Review pending certificates',       'icon' => 'approve',     'tone' => 'warning', 'href' => route('admin.certificates.index')],
                ['title' => 'Manage inventory',   'hint' => 'Check supplies and restock levels', 'icon' => 'inventory',   'tone' => 'success', 'href' => route('admin.inventory.index')],
            ],
            'recentActivity' => [
                ['title' => 'New patient registered', 'meta' => 'Maria Santos &middot; 2 min ago',   'dot' => 'success'],
                ['title' => 'Certificate request submitted', 'meta' => 'Jose Dela Cruz &middot; 15 min ago', 'dot' => 'warning'],
                ['title' => 'Visit recorded by staff', 'meta' => 'Staff Ana &middot; 1 hour ago',     'dot' => 'accent'],
                ['title' => 'Referral sent to City Hospital', 'meta' => 'Patient #1024 &middot; 3 hours ago', 'dot' => 'primary'],
                ['title' => 'Inventory low: Paracetamol', 'meta' => 'Updated by Staff Ben &middot; today', 'dot' => 'danger'],
            ],
            'inventoryAlerts' => [
                ['name' => 'Paracetamol 500mg', 'tag' => 'Low',       'tone' => 'warning'],
                ['name' => 'Cotton swabs',      'tag' => 'Out',       'tone' => 'danger'],
                ['name' => 'Alcohol 70%',       'tag' => 'Expiring',  'tone' => 'warning'],
                ['name' => 'Gauze pads',        'tag' => 'In stock',  'tone' => 'success'],
            ],
            'notifications' => $notifications,
            'unreadCount'   => $unreadCount,
        ];
    }

    private function staffData(Request $request): array
    {
        $user = $request->user();
        [$notifications, $unreadCount] = $this->notificationDataFor($user?->id);

        return [
            'headline' => 'Hi ' . ($user?->name ?? 'Staff') . ', ready for today?',
            'subtext'  => 'Your queue, pending follow-ups, and inventory alerts - all in one place.',
            'stats' => [
                ['label' => "Today's visits",      'value' => '8',  'icon' => 'visits',       'tone' => 'accent',  'delta' => '2 scheduled next',  'trend' => 'flat'],
                ['label' => 'Pending follow-ups', 'value' => '4',  'icon' => 'clock',        'tone' => 'warning', 'delta' => 'Needs check-in',    'trend' => 'flat'],
                ['label' => 'Certificates in review', 'value' => '3', 'icon' => 'certificates', 'tone' => 'primary', 'delta' => 'Awaiting admin', 'trend' => 'flat'],
                ['label' => 'Inventory alerts',    'value' => '2', 'icon' => 'alerts',       'tone' => 'danger',  'delta' => 'Low stock',         'trend' => 'down'],
            ],
            'actions' => [
                ['title' => 'Record a visit',     'hint' => 'Walk-in or appointment',           'icon' => 'visit-add',  'tone' => 'primary', 'href' => route('staff.visits.create')],
                ['title' => 'Update referral',   'hint' => 'Track external referrals',         'icon' => 'referral',   'tone' => 'accent',  'href' => route('staff.referrals.index')],
                ['title' => 'Process certificate','hint' => 'Prepare certificates for approval','icon' => 'certificate','tone' => 'warning', 'href' => route('staff.certificates.index')],
                ['title' => 'Check inventory',   'hint' => 'Verify stock before use',          'icon' => 'inventory',  'tone' => 'success', 'href' => route('staff.inventory.index')],
            ],
            'todayQueue' => [
                ['time' => '09:00', 'patient' => 'Maria Santos',   'reason' => 'Headache, nausea',        'status' => 'active'],
                ['time' => '09:30', 'patient' => 'Jose Dela Cruz', 'reason' => 'Follow-up: BP check',    'status' => 'pending'],
                ['time' => '10:00', 'patient' => 'Anna Rivera',    'reason' => 'Medical certificate',    'status' => 'pending'],
                ['time' => '11:00', 'patient' => 'Kevin Cruz',     'reason' => 'Minor cut, dressing',    'status' => 'done'],
            ],
            'inventoryAlerts' => [
                ['name' => 'Paracetamol 500mg', 'tag' => 'Low',      'tone' => 'warning'],
                ['name' => 'Cotton swabs',      'tag' => 'Out',      'tone' => 'danger'],
            ],
            'notifications' => $notifications,
            'unreadCount'   => $unreadCount,
        ];
    }

    private function clientData(Request $request): array
    {
        $user = $request->user();
        [$notifications, $unreadCount] = $this->notificationDataFor($user?->id);
        $patient = $user?->patient()->first();

        $visitCount = $patient
            ? ClinicVisit::query()->where('patient_id', $patient->id)->count()
            : 0;

        $certificateCount = $patient
            ? HealthCertificate::query()->where('patient_id', $patient->id)->count()
            : 0;

        $referralCount = $patient
            ? Referral::query()->where('patient_id', $patient->id)->count()
            : 0;

        $requestCount = ServiceRequest::query()
            ->where('user_id', $user->id)
            ->count();

        $latestVisit = $patient
            ? ClinicVisit::query()
                ->where('patient_id', $patient->id)
                ->latest('visit_date')
                ->latest('id')
                ->first()
            : null;

        $recentRequests = ServiceRequest::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->limit(5)
            ->get();

        $certificateStatusSummary = $patient
            ? HealthCertificate::query()
                ->where('patient_id', $patient->id)
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
            : collect();

        return [
            'headline' => 'Hello, ' . ($user?->name ?? 'there') . '!',
            'subtext'  => 'Track your requests, certificates, referrals, and visit history in one place.',
            'patient'  => $patient,
            'stats' => [
                [
                    'label' => 'My clinic visits',
                    'value' => (string) $visitCount,
                    'icon'  => 'visits',
                    'tone'  => 'accent',
                    'delta' => $latestVisit ? ('Latest: ' . $latestVisit->visit_date?->format('M j, Y')) : 'No visits yet',
                    'trend' => 'flat',
                ],
                [
                    'label' => 'My certificates',
                    'value' => (string) $certificateCount,
                    'icon'  => 'certificates',
                    'tone'  => 'primary',
                    'delta' => ((int) ($certificateStatusSummary[HealthCertificate::STATUS_RELEASED] ?? 0)) . ' released',
                    'trend' => 'flat',
                ],
                [
                    'label' => 'My referrals',
                    'value' => (string) $referralCount,
                    'icon'  => 'referrals',
                    'tone'  => 'info',
                    'delta' => ((int) Referral::query()
                        ->when($patient, fn ($q) => $q->where('patient_id', $patient->id), fn ($q) => $q->whereRaw('1=0'))
                        ->whereIn('status', [Referral::STATUS_PENDING, Referral::STATUS_SCHEDULED, Referral::STATUS_FOR_FOLLOWUP])
                        ->count()) . ' active',
                    'trend' => 'flat',
                ],
                [
                    'label' => 'My requests',
                    'value' => (string) $requestCount,
                    'icon'  => 'requests',
                    'tone'  => 'success',
                    'delta' => ((int) ServiceRequest::query()
                        ->where('user_id', $user->id)
                        ->whereNotIn('status', ServiceRequest::TERMINAL_STATUSES)
                        ->count()) . ' in progress',
                    'trend' => 'flat',
                ],
            ],
            'actions' => [
                [
                    'title' => 'Request Health Clearance',
                    'hint'  => 'Submit a clearance request to the clinic',
                    'icon'  => 'request',
                    'tone'  => 'primary',
                    'href'  => route('client.requests.create', ['type' => ServiceRequest::TYPE_HEALTH_CLEARANCE]),
                ],
                [
                    'title' => 'Request Medical Certificate',
                    'hint'  => 'Submit a certificate request with purpose',
                    'icon'  => 'certificates',
                    'tone'  => 'accent',
                    'href'  => route('client.requests.create', ['type' => ServiceRequest::TYPE_MEDICAL_CERTIFICATE]),
                ],
                [
                    'title' => 'Request Consultation',
                    'hint'  => 'Describe your concern and preferred date',
                    'icon'  => 'history',
                    'tone'  => 'success',
                    'href'  => route('client.requests.create', ['type' => ServiceRequest::TYPE_CONSULTATION]),
                ],
                [
                    'title' => 'Send Inquiry',
                    'hint'  => 'Ask non-emergency clinic questions',
                    'icon'  => 'profile',
                    'tone'  => 'warning',
                    'href'  => route('client.requests.create', ['type' => ServiceRequest::TYPE_CLINIC_INQUIRY]),
                ],
            ],
            'recentVisits' => $patient
                ? ClinicVisit::query()
                    ->where('patient_id', $patient->id)
                    ->latest('visit_date')
                    ->latest('id')
                    ->limit(5)
                    ->get()
                    ->map(fn (ClinicVisit $visit) => [
                        'date'   => $visit->visit_date?->format('M j, Y') ?? '—',
                        'reason' => $visit->chief_complaint ?: 'No chief complaint recorded',
                        'status' => $visit->status,
                    ])
                    ->all()
                : [],
            'recentRequests' => $recentRequests,
            'certificateStatusSummary' => [
                'released' => (int) ($certificateStatusSummary[HealthCertificate::STATUS_RELEASED] ?? 0),
                'approved' => (int) ($certificateStatusSummary[HealthCertificate::STATUS_APPROVED] ?? 0),
                'pending'  => (int) ($certificateStatusSummary[HealthCertificate::STATUS_PENDING] ?? 0),
                'rejected' => (int) ($certificateStatusSummary[HealthCertificate::STATUS_REJECTED] ?? 0),
            ],
            'notifications' => $notifications,
            'unreadCount'   => $unreadCount,
        ];
    }

    private function notificationDataFor(?int $userId): array
    {
        if (! $userId) {
            return [collect(), 0];
        }

        $notifications = Notification::query()
            ->where('user_id', $userId)
            ->latest('id')
            ->limit(10)
            ->get();

        $unreadCount = Notification::query()
            ->where('user_id', $userId)
            ->where('is_read', false)
            ->count();

        return [$notifications, $unreadCount];
    }
}
