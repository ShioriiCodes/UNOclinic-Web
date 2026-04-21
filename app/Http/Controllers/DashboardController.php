<?php

namespace App\Http\Controllers;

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
        ];
    }

    private function staffData(Request $request): array
    {
        $user = $request->user();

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
        ];
    }

    private function clientData(Request $request): array
    {
        $user = $request->user();

        return [
            'headline' => 'Hello, ' . ($user?->name ?? 'there') . '!',
            'subtext'  => 'View your visits, request certificates, and keep your profile up to date.',
            'stats' => [
                ['label' => 'My clinic visits',       'value' => '6', 'icon' => 'visits',       'tone' => 'accent',  'delta' => 'Last visit: Mar 18',   'trend' => 'flat'],
                ['label' => 'Certificate requests',   'value' => '2', 'icon' => 'certificates', 'tone' => 'primary', 'delta' => '1 approved',           'trend' => 'up'],
                ['label' => 'Referral status',        'value' => '1', 'icon' => 'referrals',    'tone' => 'info',    'delta' => 'In progress',          'trend' => 'flat'],
                ['label' => 'Announcements',          'value' => '3', 'icon' => 'announcement', 'tone' => 'success', 'delta' => 'New this week',        'trend' => 'up'],
            ],
            'actions' => [
                ['title' => 'Request certificate', 'hint' => 'Ask the clinic to issue one',   'icon' => 'request',  'tone' => 'primary', 'href' => route('client.certificates.index')],
                ['title' => 'View health record',  'hint' => 'Your records and latest notes', 'icon' => 'records',  'tone' => 'accent',  'href' => '#', 'disabled' => true],
                ['title' => 'Visit history',       'hint' => 'All your past clinic visits',   'icon' => 'history',  'tone' => 'success', 'href' => route('client.visits.index')],
                ['title' => 'Update profile',      'hint' => 'Keep your info accurate',       'icon' => 'profile',  'tone' => 'warning', 'href' => route('profile.edit')],
            ],
            'recentVisits' => [
                ['date' => 'Mar 18, 2026', 'reason' => 'General check-up',        'status' => 'done'],
                ['date' => 'Feb 02, 2026', 'reason' => 'Medical certificate',     'status' => 'approved'],
                ['date' => 'Jan 15, 2026', 'reason' => 'Follow-up consultation',  'status' => 'done'],
            ],
            'announcements' => [
                ['title' => 'Clinic holiday hours', 'meta' => 'Clinic closes early on April 30.', 'dot' => 'accent'],
                ['title' => 'Free flu vaccination', 'meta' => 'Walk-ins welcome this Friday.',    'dot' => 'success'],
                ['title' => 'Update your contact info', 'meta' => 'Please verify your number.',    'dot' => 'warning'],
            ],
        ];
    }
}
