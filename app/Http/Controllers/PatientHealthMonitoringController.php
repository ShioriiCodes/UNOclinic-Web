<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\PatientHealthMonitoring;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * PatientHealthMonitoringController
 *
 * Full CRUD for Section I of the IT Student Health Record Clinic form —
 * the "Periodic Health Monitoring" table (different from clinic_visits,
 * which are complaint-driven consultations).
 *
 * Route prefix is admin|staff. The same controller serves both areas;
 * the area helper picks the Blade folder and redirect target. Clients
 * see their own monitoring entries through the show-page panel and do
 * not use these endpoints.
 */
class PatientHealthMonitoringController extends Controller
{
    /* ------------------------------------------------------------------
     |  Area helpers
     | ------------------------------------------------------------------ */
    protected function area(Request $request): string
    {
        $segment = $request->segment(1);

        return in_array($segment, ['admin', 'staff'], true) ? $segment : 'staff';
    }

    protected function view(Request $request, string $action, array $data = []): View
    {
        $area = $this->area($request);

        return view("{$area}.monitorings.{$action}", array_merge([
            'area' => $area,
        ], $data));
    }

    protected function backToPatient(Request $request, Patient $patient): RedirectResponse
    {
        $area = $this->area($request);

        return redirect()
            ->route("{$area}.patients.show", $patient)
            ->withFragment('monitoring');
    }

    /* ------------------------------------------------------------------
     |  Validation
     | ------------------------------------------------------------------ */
    protected function rules(): array
    {
        return [
            'monitoring_date'   => ['required', 'date', 'before_or_equal:today'],
            'blood_pressure'    => ['nullable', 'string', 'max:20'],
            'pulse_rate'        => ['nullable', 'string', 'max:20'],
            'respiratory_rate'  => ['nullable', 'string', 'max:20'],
            'temperature'       => ['nullable', 'string', 'max:20'],
            'height'            => ['nullable', 'numeric', 'between:0,300'],
            'weight'            => ['nullable', 'numeric', 'between:0,500'],
            'body_mass_index'   => ['nullable', 'numeric', 'between:0,100'],
            'remarks'           => ['nullable', 'string', 'max:500'],
        ];
    }

    /* ------------------------------------------------------------------
     |  Screens
     | ------------------------------------------------------------------ */
    public function create(Request $request, Patient $patient): View
    {
        return $this->view($request, 'create', [
            'patient'    => $patient,
            'monitoring' => new PatientHealthMonitoring([
                'monitoring_date' => now()->toDateString(),
                'height'          => $patient->healthMonitorings()->latest('monitoring_date')->value('height'),
                'weight'          => $patient->healthMonitorings()->latest('monitoring_date')->value('weight'),
            ]),
        ]);
    }

    public function store(Request $request, Patient $patient): RedirectResponse
    {
        $data = $request->validate($this->rules());

        // Auto-compute BMI when not supplied but both height + weight are.
        if (empty($data['body_mass_index'])) {
            $data['body_mass_index'] = PatientHealthMonitoring::calculateBmi(
                isset($data['height']) ? (float) $data['height'] : null,
                isset($data['weight']) ? (float) $data['weight'] : null,
            );
        }

        $data['recorded_by'] = $request->user()->id;

        $patient->healthMonitorings()->create($data);

        return $this->backToPatient($request, $patient)
            ->with('status', 'Monitoring entry saved.');
    }

    public function edit(Request $request, Patient $patient, PatientHealthMonitoring $monitoring): View
    {
        abort_unless($monitoring->patient_id === $patient->id, 404);

        return $this->view($request, 'edit', [
            'patient'    => $patient,
            'monitoring' => $monitoring,
        ]);
    }

    public function update(Request $request, Patient $patient, PatientHealthMonitoring $monitoring): RedirectResponse
    {
        abort_unless($monitoring->patient_id === $patient->id, 404);

        $data = $request->validate($this->rules());

        if (empty($data['body_mass_index'])) {
            $data['body_mass_index'] = PatientHealthMonitoring::calculateBmi(
                isset($data['height']) ? (float) $data['height'] : null,
                isset($data['weight']) ? (float) $data['weight'] : null,
            );
        }

        $monitoring->update($data);

        return $this->backToPatient($request, $patient)
            ->with('status', 'Monitoring entry updated.');
    }

    public function destroy(Request $request, Patient $patient, PatientHealthMonitoring $monitoring): RedirectResponse
    {
        abort_unless($monitoring->patient_id === $patient->id, 404);

        // Only admins may delete monitoring rows (audit / data retention).
        abort_unless($request->user()?->isAdmin(), 403);

        $monitoring->delete();

        return $this->backToPatient($request, $patient)
            ->with('status', 'Monitoring entry removed.');
    }
}
