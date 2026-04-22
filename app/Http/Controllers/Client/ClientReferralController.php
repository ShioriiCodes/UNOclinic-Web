<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Referral;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * ClientReferralController
 *
 * Read-only client self-view for Referrals. Clients can ONLY see
 * referral records tied to the patient record linked to their user
 * account.
 */
class ClientReferralController extends Controller
{
    public function index(Request $request): View
    {
        $user    = $request->user();
        $patient = $user?->patient()?->first();
        $filters = $request->only(['status', 'date']);

        $referrals = $patient
            ? Referral::query()
                ->with(['visit:id,visit_date', 'creator:id,name'])
                ->where('patient_id', $patient->id)
                ->ofStatus($filters['status'] ?? null)
                ->onDate($filters['date'] ?? null)
                ->orderByDesc('referral_date')
                ->orderByDesc('id')
                ->paginate(10)
                ->withQueryString()
            : null;

        return view('client.referrals.index', [
            'patient'   => $patient,
            'referrals' => $referrals,
            'filters'   => $filters,
        ]);
    }

    public function show(Request $request, Referral $referral): View
    {
        $user    = $request->user();
        $patient = $user?->patient()?->first();

        abort_unless(
            $patient && $referral->patient_id === $patient->id,
            404
        );

        $referral->loadMissing([
            'patient',
            'visit.attendant',
            'creator',
        ]);

        return view('client.referrals.show', [
            'referral' => $referral,
        ]);
    }
}
