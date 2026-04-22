<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\ClinicVisit;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * ClientVisitController
 *
 * Read-only self-view. Clients can ONLY see visits belonging to the
 * patient record linked to their user account. If no patient record is
 * linked yet, the view renders an empty-state with guidance.
 */
class ClientVisitController extends Controller
{
    public function index(Request $request): View
    {
        $user    = $request->user();
        $patient = $user?->patient()?->first();
        $filters = $request->only(['status', 'date']);

        $visits = $patient
            ? ClinicVisit::query()
                ->with('attendant:id,name')
                ->where('patient_id', $patient->id)
                ->ofStatus($filters['status'] ?? null)
                ->onDate($filters['date'] ?? null)
                ->orderByDesc('visit_date')
                ->orderByDesc('visit_time')
                ->paginate(10)
                ->withQueryString()
            : null;

        return view('client.visits.index', [
            'patient' => $patient,
            'visits'  => $visits,
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, ClinicVisit $visit): View
    {
        $user    = $request->user();
        $patient = $user?->patient()?->first();

        // Hard guard: block clients from peeking at visits that don't
        // belong to their linked patient record.
        abort_unless(
            $patient && $visit->patient_id === $patient->id,
            404
        );

        $visit->loadMissing(['patient', 'attendant']);

        return view('client.visits.show', [
            'visit' => $visit,
        ]);
    }
}
