@php
    /**
     * Health monitoring create/edit form.
     * Expects:
     *   $area       - 'admin' | 'staff'
     *   $patient    - Patient model
     *   $monitoring - PatientHealthMonitoring (new or existing)
     *   $mode       - 'create' | 'edit'
     */
    $mode   = $mode ?? ($monitoring->exists ? 'edit' : 'create');
    $action = $mode === 'edit'
        ? route("{$area}.patients.monitorings.update", [$patient, $monitoring])
        : route("{$area}.patients.monitorings.store", [$patient]);

    $val = function (string $field, $default = null) use ($monitoring) {
        return old($field, data_get($monitoring, $field, $default));
    };
    $monitoringDate = old('monitoring_date',
        $monitoring->monitoring_date?->format('Y-m-d')
        ?? now()->toDateString());
@endphp

<form method="POST" action="{{ $action }}" class="patient-form" novalidate>
    @csrf
    @if ($mode === 'edit') @method('PATCH') @endif

    <section class="form-section" aria-labelledby="section-monitoring">
        <header class="form-section__head">
            <h3 id="section-monitoring">Monitoring entry</h3>
            <p>Scheduled vitals snapshot — not a complaint-driven consultation.</p>
        </header>

        <div class="form-grid">
            <div class="form-group">
                <label for="monitoring_date">Date <span class="req">*</span></label>
                <input type="date" id="monitoring_date" name="monitoring_date" value="{{ $monitoringDate }}"
                       class="form-control @error('monitoring_date') is-invalid @enderror"
                       max="{{ now()->toDateString() }}" required>
                @error('monitoring_date') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="blood_pressure">Blood pressure</label>
                <input type="text" id="blood_pressure" name="blood_pressure" value="{{ $val('blood_pressure') }}" class="form-control" maxlength="20" placeholder="e.g. 120/80">
            </div>

            <div class="form-group">
                <label for="pulse_rate">Pulse rate</label>
                <input type="text" id="pulse_rate" name="pulse_rate" value="{{ $val('pulse_rate') }}" class="form-control" maxlength="20" placeholder="bpm">
            </div>

            <div class="form-group">
                <label for="respiratory_rate">Respiratory rate</label>
                <input type="text" id="respiratory_rate" name="respiratory_rate" value="{{ $val('respiratory_rate') }}" class="form-control" maxlength="20" placeholder="breaths/min">
            </div>

            <div class="form-group">
                <label for="temperature">Temperature</label>
                <input type="text" id="temperature" name="temperature" value="{{ $val('temperature') }}" class="form-control" maxlength="20" placeholder="°C">
            </div>

            <div class="form-group">
                <label for="height">Height (cm)</label>
                <input type="number" step="0.01" min="0" max="300" id="height" name="height" value="{{ $val('height') }}" class="form-control">
            </div>

            <div class="form-group">
                <label for="weight">Weight (kg)</label>
                <input type="number" step="0.01" min="0" max="500" id="weight" name="weight" value="{{ $val('weight') }}" class="form-control">
            </div>

            <div class="form-group">
                <label for="body_mass_index">BMI</label>
                <input type="number" step="0.01" min="0" max="100" id="body_mass_index" name="body_mass_index" value="{{ $val('body_mass_index') }}" class="form-control" placeholder="Auto-computed if left blank">
                <span class="form-hint">Leave blank to auto-compute from height &amp; weight.</span>
            </div>

            <div class="form-group form-group--full">
                <label for="remarks">Remarks</label>
                <textarea id="remarks" name="remarks" rows="3" class="form-control" maxlength="500">{{ $val('remarks') }}</textarea>
            </div>
        </div>
    </section>

    <div class="form-actions">
        <a href="{{ route("{$area}.patients.show", $patient) }}#monitoring" class="btn btn-outline">Cancel</a>
        <button type="submit" class="btn btn-primary" data-btn-loading data-loading-text="Saving…">
            {{ $mode === 'edit' ? 'Save changes' : 'Record monitoring entry' }}
        </button>
    </div>
</form>
