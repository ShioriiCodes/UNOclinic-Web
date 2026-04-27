<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClientVisitIntakeRequest;
use App\Models\ClinicVisit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * ClientVisitController
 *
 * Self-service visit module for clients.
 *
 * Clients can:
 *   - view only their own visits
 *   - submit a pre-consultation intake (chief complaint + notes)
 *
 * Clients cannot encode official vitals/clinical outcomes; those remain
 * staff/admin responsibilities and are completed during consultation.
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

    public function create(Request $request): View
    {
        $patient = $request->user()?->patient()?->first();

        return view('client.visits.create', [
            'patient' => $patient,
        ]);
    }

    public function store(ClientVisitIntakeRequest $request): RedirectResponse
    {
        $patient = $request->user()?->patient()?->first();

        abort_unless($patient, 422, 'No patient record is linked to this account yet.');

        $data = $request->validated();

        $visit = ClinicVisit::create([
            'patient_id'       => $patient->id,
            'visit_date'       => now()->toDateString(),
            'visit_time'       => now()->format('H:i'),
            'chief_complaint'  => $data['chief_complaint'],
            'notes'            => $data['notes'] ?? null,
            'status'           => ClinicVisit::STATUS_PENDING,
            'attended_by'      => null,
            'assessment'       => null,
            'action_taken'     => null,
            'medications_given'=> null,
            'health_teachings' => null,
            'temperature'      => null,
            'blood_pressure'   => null,
            'pulse_rate'       => null,
            'respiratory_rate' => null,
            'oxygen_saturation'=> null,
            'weight'           => null,
            'height'           => null,
        ]);

        return redirect()
            ->route('client.visits.show', $visit)
            ->with('status', 'Your clinic visit request was submitted. Clinic staff will complete vitals during your consultation.');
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
