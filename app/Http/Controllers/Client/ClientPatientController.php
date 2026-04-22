<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * ClientPatientController
 *
 * Renders /client/my-record for the currently authenticated client user.
 * A client can only ever see their OWN patient record (enforced by
 * ->user->patient, never by an id parameter). If no record is linked,
 * we render a friendly empty state.
 *
 * This separation from PatientController is deliberate: the public
 * controller contains admin/staff flows that should never be reachable
 * from a client route - keeping them apart removes the chance of a
 * client ever accessing another patient by id.
 */
class ClientPatientController extends Controller
{
    public function show(Request $request): View
    {
        $user    = $request->user();
        $patient = $user?->patient()?->first();

        $recentMonitorings = collect();
        if ($patient) {
            $patient->loadMissing([
                'parents', 'guardians',
                'medicalHistories.condition',
                'patientAllergies', 'medications', 'hospitalizations',
                'consents' => fn ($q) => $q->latest('signed_at'),
            ]);

            $recentMonitorings = $patient->healthMonitorings()
                ->with('recorder:id,name')
                ->orderByDesc('monitoring_date')
                ->orderByDesc('id')
                ->limit(10)
                ->get();
        }

        return view('client.my-record', [
            'patient'           => $patient,
            'recentMonitorings' => $recentMonitorings,
        ]);
    }
}
