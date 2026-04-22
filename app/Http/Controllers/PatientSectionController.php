<?php

namespace App\Http\Controllers;

use App\Models\MedicalCondition;
use App\Models\Patient;
use App\Models\PatientAllergy;
use App\Models\PatientGuardian;
use App\Models\PatientHospitalization;
use App\Models\PatientMedicalHistory;
use App\Models\PatientMedication;
use App\Models\PatientParent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * PatientSectionController
 *
 * Thin, capstone-appropriate handler for the REPEATING sub-records of the
 * IT Student Health Record Clinic form:
 *
 *   - Parents              (Section B)
 *   - Guardians            (Section C)
 *   - Medical histories    (Section D — linked to medical_conditions master)
 *   - Allergies            (Section F)
 *   - Medications          (Section E)
 *   - Hospitalizations     (Section G)
 *
 * Each section supports "append a new row" and "delete a row" from the
 * patient show page. We deliberately skip a per-row edit form for now —
 * users can delete and re-add. This keeps the UI footprint small while
 * still covering the paper form fully.
 *
 * Health Monitoring (Section I) and Consent (Section H) are handled by
 * their own controllers because they have their own workflows.
 */
class PatientSectionController extends Controller
{
    /* ------------------------------------------------------------------
     |  Area helper (mirrors PatientController::area)
     | ------------------------------------------------------------------ */
    protected function area(Request $request): string
    {
        $segment = $request->segment(1);

        return in_array($segment, ['admin', 'staff'], true) ? $segment : 'staff';
    }

    protected function backToPatient(Request $request, Patient $patient, string $anchor): RedirectResponse
    {
        $area = $this->area($request);

        return redirect()
            ->route("{$area}.patients.show", $patient)
            ->withFragment($anchor);
    }

    /* ==================================================================
     |  PARENTS
     |  POST   /patients/{patient}/parents
     |  DELETE /patients/{patient}/parents/{parent}
     | ================================================================== */
    public function storeParent(Request $request, Patient $patient): RedirectResponse
    {
        $data = Validator::make($request->all(), [
            'name'                    => ['required', 'string', 'max:150'],
            'relationship_to_student' => ['nullable', 'string', 'max:60'],
            'contact_number'          => ['nullable', 'string', 'max:30'],
            'address'                 => ['nullable', 'string', 'max:255'],
            'occupation'              => ['nullable', 'string', 'max:120'],
        ])->validate();

        $patient->parents()->create($data);

        return $this->backToPatient($request, $patient, 'parents')
            ->with('status', 'Parent added.');
    }

    public function destroyParent(Request $request, Patient $patient, PatientParent $parent): RedirectResponse
    {
        abort_unless($parent->patient_id === $patient->id, 404);
        $parent->delete();

        return $this->backToPatient($request, $patient, 'parents')
            ->with('status', 'Parent removed.');
    }

    /* ==================================================================
     |  GUARDIANS
     | ================================================================== */
    public function storeGuardian(Request $request, Patient $patient): RedirectResponse
    {
        $data = Validator::make($request->all(), [
            'name'                    => ['required', 'string', 'max:150'],
            'relationship_to_student' => ['nullable', 'string', 'max:60'],
            'contact_number'          => ['nullable', 'string', 'max:30'],
            'address'                 => ['nullable', 'string', 'max:255'],
            'occupation'              => ['nullable', 'string', 'max:120'],
        ])->validate();

        $patient->guardians()->create($data);

        return $this->backToPatient($request, $patient, 'guardians')
            ->with('status', 'Guardian added.');
    }

    public function destroyGuardian(Request $request, Patient $patient, PatientGuardian $guardian): RedirectResponse
    {
        abort_unless($guardian->patient_id === $patient->id, 404);
        $guardian->delete();

        return $this->backToPatient($request, $patient, 'guardians')
            ->with('status', 'Guardian removed.');
    }

    /* ==================================================================
     |  MEDICAL HISTORY  (Section D, linked to medical_conditions master)
     | ================================================================== */
    public function storeMedicalHistory(Request $request, Patient $patient): RedirectResponse
    {
        $data = Validator::make($request->all(), [
            'medical_condition_id' => ['required', 'integer', 'exists:medical_conditions,id'],
            'date_occurred'        => ['nullable', 'date', 'before_or_equal:today'],
            'notes'                => ['nullable', 'string', 'max:500'],
        ])->validate();

        // Prevent duplicate condition entries per patient (matches unique index).
        $exists = $patient->medicalHistories()
            ->where('medical_condition_id', $data['medical_condition_id'])
            ->exists();

        if ($exists) {
            return $this->backToPatient($request, $patient, 'history')
                ->withErrors(['medical_condition_id' => 'That condition is already on file for this patient.']);
        }

        $patient->medicalHistories()->create($data);

        return $this->backToPatient($request, $patient, 'history')
            ->with('status', 'Condition recorded.');
    }

    public function destroyMedicalHistory(Request $request, Patient $patient, PatientMedicalHistory $history): RedirectResponse
    {
        abort_unless($history->patient_id === $patient->id, 404);
        $history->delete();

        return $this->backToPatient($request, $patient, 'history')
            ->with('status', 'Condition removed.');
    }

    /* ==================================================================
     |  ALLERGIES  (Section F)
     | ================================================================== */
    public function storeAllergy(Request $request, Patient $patient): RedirectResponse
    {
        $data = Validator::make($request->all(), [
            'allergy_type'                => ['required', 'in:' . implode(',', PatientAllergy::TYPES)],
            'allergy_name_or_description' => ['required', 'string', 'max:255'],
            'severity'                    => ['nullable', 'string', 'max:30'],
        ])->validate();

        $patient->patientAllergies()->create($data);

        return $this->backToPatient($request, $patient, 'allergies')
            ->with('status', 'Allergy added.');
    }

    public function destroyAllergy(Request $request, Patient $patient, PatientAllergy $allergy): RedirectResponse
    {
        abort_unless($allergy->patient_id === $patient->id, 404);
        $allergy->delete();

        return $this->backToPatient($request, $patient, 'allergies')
            ->with('status', 'Allergy removed.');
    }

    /* ==================================================================
     |  MEDICATIONS  (Section E)
     | ================================================================== */
    public function storeMedication(Request $request, Patient $patient): RedirectResponse
    {
        $data = Validator::make($request->all(), [
            'medication_name_or_description' => ['required', 'string', 'max:255'],
            'dosage'                         => ['nullable', 'string', 'max:120'],
            'frequency'                      => ['nullable', 'string', 'max:120'],
            'notes'                          => ['nullable', 'string', 'max:500'],
        ])->validate();

        $patient->medications()->create($data);

        return $this->backToPatient($request, $patient, 'medications')
            ->with('status', 'Medication added.');
    }

    public function destroyMedication(Request $request, Patient $patient, PatientMedication $medication): RedirectResponse
    {
        abort_unless($medication->patient_id === $patient->id, 404);
        $medication->delete();

        return $this->backToPatient($request, $patient, 'medications')
            ->with('status', 'Medication removed.');
    }

    /* ==================================================================
     |  HOSPITALIZATIONS  (Section G)
     | ================================================================== */
    public function storeHospitalization(Request $request, Patient $patient): RedirectResponse
    {
        $data = Validator::make($request->all(), [
            'description'          => ['required', 'string', 'max:255'],
            'hospitalization_date' => ['nullable', 'date', 'before_or_equal:today'],
            'hospital_name'        => ['nullable', 'string', 'max:150'],
            'notes'                => ['nullable', 'string', 'max:500'],
        ])->validate();

        $patient->hospitalizations()->create($data);

        return $this->backToPatient($request, $patient, 'hospitalizations')
            ->with('status', 'Hospitalization added.');
    }

    public function destroyHospitalization(Request $request, Patient $patient, PatientHospitalization $hospitalization): RedirectResponse
    {
        abort_unless($hospitalization->patient_id === $patient->id, 404);
        $hospitalization->delete();

        return $this->backToPatient($request, $patient, 'hospitalizations')
            ->with('status', 'Hospitalization removed.');
    }
}
