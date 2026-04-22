<?php

namespace App\Http\Controllers;

use App\Models\ClinicVisit;
use App\Models\HealthCertificate;
use App\Models\InventoryItem;
use App\Models\Patient;
use App\Models\Referral;
use App\Models\ServiceRequest;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * ReportController
 *
 * Lightweight operational reporting page for admin/staff dashboards.
 * Intentionally read-only and aggregate-only for capstone scope.
 */
class ReportController extends Controller
{
    protected function area(Request $request): string
    {
        $segment = $request->segment(1);
        return in_array($segment, ['admin', 'staff'], true) ? $segment : 'staff';
    }

    protected function view(Request $request, string $action, array $data = []): View
    {
        $area = $this->area($request);
        return view("{$area}.reports.{$action}", array_merge(['area' => $area], $data));
    }

    public function index(Request $request): View
    {
        $stats = [
            'patients_total'      => Patient::count(),
            'visits_total'        => ClinicVisit::count(),
            'visits_this_month'   => ClinicVisit::query()->whereBetween('visit_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->count(),
            'certificates_total'  => HealthCertificate::count(),
            'certificates_pending'=> HealthCertificate::query()->where('status', HealthCertificate::STATUS_PENDING)->count(),
            'referrals_total'     => Referral::count(),
            'referrals_open'      => Referral::query()->whereIn('status', [Referral::STATUS_PENDING, Referral::STATUS_SCHEDULED, Referral::STATUS_FOR_FOLLOWUP])->count(),
            'requests_total'      => ServiceRequest::count(),
            'requests_open'       => ServiceRequest::query()->whereNotIn('status', ServiceRequest::TERMINAL_STATUSES)->count(),
            'inventory_items'     => InventoryItem::count(),
            'inventory_low'       => InventoryItem::query()->where('status', InventoryItem::STATUS_ACTIVE)->get()->filter->isLowStock()->count(),
        ];

        return $this->view($request, 'index', [
            'stats' => $stats,
        ]);
    }
}

