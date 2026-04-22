<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * ClientProfileController
 *
 * Client-facing profile summary page.
 * This is read-only for clinic-managed health data. We link to the
 * existing account profile form for safe account edits (name/email),
 * while official patient/clinical details remain staff-admin managed.
 */
class ClientProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $patient = $user?->patient()?->first();

        if ($patient) {
            $patient->loadMissing([
                'parents:id,patient_id,full_name,contact_number',
                'guardians:id,patient_id,full_name,contact_number',
            ]);
        }

        return view('client.profile', [
            'user'    => $user,
            'patient' => $patient,
        ]);
    }
}

