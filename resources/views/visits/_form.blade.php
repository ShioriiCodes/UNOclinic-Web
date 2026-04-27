@php
    use App\Models\ClinicVisit;
    use App\Models\Patient;

    /**
     * Shared create/edit form for clinic visits, laid out to mirror the
     * PSU Quezon Campus IT Client Form:
     *
     *   1. Client information   (auto-filled from the selected patient)
     *   2. Vital signs
     *   3. Consultation details (chief complaint, action taken,
     *                            medications given, health teachings)
     *   4. Visit meta           (attended by, status)
     *
     * Expects:
     *   $area         - 'admin' | 'staff'
     *   $visit        - ClinicVisit model (existing or new)
     *   $mode         - 'create' | 'edit'
     *   $patients     - Collection of {id,label,type}
     *   $staffChoices - Collection of {id,name}
     */
    $mode         = $mode ?? ($visit->exists ? 'edit' : 'create');
    $patients     = $patients     ?? collect();
    $staffChoices = $staffChoices ?? collect();

    $action = $mode === 'edit'
        ? route("{$area}.visits.update", $visit)
        : route("{$area}.visits.store");

    $val = function (string $field, $default = null) use ($visit) {
        return old($field, data_get($visit, $field, $default));
    };

    $visitDate = old('visit_date',
        $visit->visit_date?->format('Y-m-d') ?? now()->toDateString()
    );
    $visitTime = old('visit_time', $visit->visit_time
        ? \Illuminate\Support\Carbon::parse($visit->visit_time)->format('H:i')
        : now()->format('H:i')
    );

    // Load the currently-selected patient (if any) so we can render the
    // read-only identity summary panel on edit or after validation errors.
    $selectedPatientId = (int) ($val('patient_id') ?: 0);
    $selectedPatient   = $selectedPatientId
        ? Patient::find($selectedPatientId)
        : ($mode === 'edit' ? $visit->patient : null);

    /*
     * Build a compact JSON map {id: {name,age,sex,address,program,initials,type}}
     * that the tiny inline script below uses to refresh the patient summary
     * panel the moment the user picks a different patient in the <select>.
     * Keeps the original server-rendered panel as a graceful fallback if JS is off.
     */
    $patientMap = $patients->mapWithKeys(fn ($p) => [
        $p->id => [
            'name'     => $p->name ?? null,
            'age'      => $p->age ?? null,
            'sex'      => $p->sex ?? null,
            'address'  => $p->address ?? null,
            'program'  => $p->program ?? null,
            'initials' => $p->initials ?? '?',
            'type'     => $p->type ?? null,
        ],
    ])->toArray();
@endphp

<form method="POST" action="{{ $action }}" class="patient-form it-client-form" novalidate>
    @csrf
    @if ($mode === 'edit')
        @method('PATCH')
    @endif

    {{-- ==================== 1. CLIENT INFORMATION ==================== --}}
    <section class="form-section" aria-labelledby="section-client">
        <header class="form-section__head">
            <h3 id="section-client">Client information</h3>
            <p>Select the patient on file. Name, age, address, sex, and program/year auto-fill from the patient record.</p>
        </header>

        <div class="form-grid">
            <div class="form-group form-group--full">
                <label for="patient_id">Patient <span class="req">*</span></label>
                <select id="patient_id" name="patient_id" class="form-control @error('patient_id') is-invalid @enderror" required>
                    <option value="">— Select patient —</option>
                    @foreach ($patients as $p)
                        <option value="{{ $p->id }}" @selected((string) $val('patient_id') === (string) $p->id)>{{ $p->label }}</option>
                    @endforeach
                </select>
                @error('patient_id') <span class="form-error">{{ $message }}</span> @enderror
                @if ($patients->isEmpty())
                    <p class="form-hint">No patient records yet. <a href="{{ route("{$area}.patients.create") }}">Add a patient</a> first.</p>
                @endif
            </div>

            <div class="form-group">
                <label for="visit_date">Date <span class="req">*</span></label>
                <input type="date" id="visit_date" name="visit_date" value="{{ $visitDate }}" class="form-control @error('visit_date') is-invalid @enderror" max="{{ now()->toDateString() }}" required>
                @error('visit_date') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="visit_time">Time <span class="req">*</span></label>
                <input type="time" id="visit_time" name="visit_time" value="{{ $visitTime }}" class="form-control @error('visit_time') is-invalid @enderror" required>
                @error('visit_time') <span class="form-error">{{ $message }}</span> @enderror
            </div>
        </div>

        {{-- Auto-filled patient summary.
             Always rendered (so JS can hydrate it live) but hidden when no
             patient is picked. Server-renders the initial selection so the
             panel works even if JS is off. --}}
        <div class="patient-summary"
             data-patient-summary
             data-patient-profile-base="{{ route("{$area}.patients.show", ['patient' => 0]) }}"
             aria-label="Selected patient"
             @unless($selectedPatient) hidden @endunless>
            <div class="patient-summary__avatar" aria-hidden="true" data-summary-initials>{{ $selectedPatient?->initials ?: '?' }}</div>
            <dl class="patient-summary__grid">
                <div><dt>Name</dt><dd data-summary-name>{{ $selectedPatient?->full_name ?? '—' }}</dd></div>
                <div><dt>Age</dt><dd data-summary-age>{{ $selectedPatient?->age ?? '—' }}</dd></div>
                <div><dt>Sex</dt><dd data-summary-sex>{{ $selectedPatient ? ucfirst($selectedPatient->sex) : '—' }}</dd></div>
                <div><dt>Program / Year</dt><dd data-summary-program>{{ $selectedPatient?->department_or_course ?: '—' }}</dd></div>
                <div class="patient-summary__full">
                    <dt>Address</dt><dd data-summary-address>{{ $selectedPatient?->address ?: '—' }}</dd>
                </div>
            </dl>
            <a href="{{ $selectedPatient ? route("{$area}.patients.show", $selectedPatient) : '#' }}"
               class="patient-summary__link"
               data-summary-link
               target="_blank" rel="noopener">View profile &rarr;</a>
        </div>

        <p class="form-hint"
           data-patient-summary-empty
           @if($selectedPatient) hidden @endif>
            Identity details (name, age, sex, address, program/year) will appear here after you choose a patient.
        </p>
    </section>

    {{-- Inline data map + live-swap enhancement.
         Plain vanilla JS, no framework, progressive enhancement. --}}
    <script type="application/json" data-patient-map>@json($patientMap)</script>
    <script>
    (function () {
        var select = document.getElementById('patient_id');
        if (!select) return;

        var mapNode   = document.querySelector('script[data-patient-map]');
        var summary   = document.querySelector('[data-patient-summary]');
        var emptyHint = document.querySelector('[data-patient-summary-empty]');
        if (!mapNode || !summary) return;

        var map;
        try { map = JSON.parse(mapNode.textContent || '{}'); } catch (e) { map = {}; }

        var base = summary.getAttribute('data-patient-profile-base') || '#';

        function fmt(v) { return (v === null || v === undefined || v === '') ? '—' : v; }
        function cap(v) { return typeof v === 'string' && v.length ? v.charAt(0).toUpperCase() + v.slice(1) : '—'; }

        function apply(id) {
            var p = map[id];
            if (!p) {
                summary.setAttribute('hidden', 'hidden');
                if (emptyHint) emptyHint.removeAttribute('hidden');
                return;
            }
            summary.removeAttribute('hidden');
            if (emptyHint) emptyHint.setAttribute('hidden', 'hidden');

            var set = function (sel, val) {
                var el = summary.querySelector(sel);
                if (el) el.textContent = fmt(val);
            };
            set('[data-summary-initials]', p.initials || '?');
            set('[data-summary-name]',     p.name);
            set('[data-summary-age]',      p.age);
            set('[data-summary-sex]',      cap(p.sex));
            set('[data-summary-program]',  p.program);
            set('[data-summary-address]',  p.address);

            var link = summary.querySelector('[data-summary-link]');
            if (link) link.setAttribute('href', base.replace(/\/0(\?|$)/, '/' + id + '$1'));
        }

        select.addEventListener('change', function () { apply(select.value); });
    })();
    </script>

    {{-- ==================== 2. VITAL SIGNS ==================== --}}
    <section class="form-section" aria-labelledby="section-vitals">
        <header class="form-section__head">
            <h3 id="section-vitals">Vital signs</h3>
            <p>Record only the measurements actually taken during the visit.</p>
        </header>

        <div class="form-grid form-grid--vitals">
            <div class="form-group">
                <label for="blood_pressure">BP (Blood pressure)</label>
                <input type="text" id="blood_pressure" name="blood_pressure" value="{{ $val('blood_pressure') }}" class="form-control @error('blood_pressure') is-invalid @enderror" maxlength="15" placeholder="e.g. 120/80">
                @error('blood_pressure') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="height">Height</label>
                <input type="text" id="height" name="height" value="{{ $val('height') }}" class="form-control @error('height') is-invalid @enderror" maxlength="10" placeholder="cm">
                @error('height') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="temperature">Temperature</label>
                <input type="text" id="temperature" name="temperature" value="{{ $val('temperature') }}" class="form-control @error('temperature') is-invalid @enderror" maxlength="10" placeholder="e.g. 36.8 °C">
                @error('temperature') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="weight">Weight</label>
                <input type="text" id="weight" name="weight" value="{{ $val('weight') }}" class="form-control @error('weight') is-invalid @enderror" maxlength="10" placeholder="kg">
                @error('weight') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="pulse_rate">Pulse rate</label>
                <input type="text" id="pulse_rate" name="pulse_rate" value="{{ $val('pulse_rate') }}" class="form-control @error('pulse_rate') is-invalid @enderror" maxlength="10" placeholder="bpm">
                @error('pulse_rate') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="oxygen_saturation">Oxygen saturation</label>
                <input type="text" id="oxygen_saturation" name="oxygen_saturation" value="{{ $val('oxygen_saturation') }}" class="form-control @error('oxygen_saturation') is-invalid @enderror" maxlength="10" placeholder="%">
                @error('oxygen_saturation') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="respiratory_rate">Respiratory rate</label>
                <input type="text" id="respiratory_rate" name="respiratory_rate" value="{{ $val('respiratory_rate') }}" class="form-control @error('respiratory_rate') is-invalid @enderror" maxlength="10" placeholder="breaths/min">
                @error('respiratory_rate') <span class="form-error">{{ $message }}</span> @enderror
            </div>
        </div>
    </section>

    {{-- ==================== 3. CONSULTATION DETAILS ==================== --}}
    <section class="form-section" aria-labelledby="section-consult">
        <header class="form-section__head">
            <h3 id="section-consult">Consultation details</h3>
            <p>Mirrors the IT Client Form: chief complaint, action taken, medications given, and health teachings.</p>
        </header>

        <div class="form-grid">
            <div class="form-group form-group--full">
                <label for="chief_complaint">Chief complaint <span class="req">*</span></label>
                <textarea id="chief_complaint" name="chief_complaint" rows="3" class="form-control @error('chief_complaint') is-invalid @enderror" required placeholder="What the patient reported.">{{ $val('chief_complaint') }}</textarea>
                @error('chief_complaint') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group form-group--full">
                <label for="action_taken">Action taken</label>
                <textarea id="action_taken" name="action_taken" rows="3" class="form-control @error('action_taken') is-invalid @enderror" placeholder="What the nurse / clinician did.">{{ $val('action_taken') }}</textarea>
                @error('action_taken') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group form-group--full">
                <label for="medications_given">Medications given</label>
                <textarea id="medications_given" name="medications_given" rows="3" class="form-control @error('medications_given') is-invalid @enderror" placeholder="Drug name, dose, route, time.">{{ $val('medications_given') }}</textarea>
                @error('medications_given') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group form-group--full">
                <label for="health_teachings">Health teachings</label>
                <textarea id="health_teachings" name="health_teachings" rows="3" class="form-control @error('health_teachings') is-invalid @enderror" placeholder="Advice and education given to the patient.">{{ $val('health_teachings') }}</textarea>
                @error('health_teachings') <span class="form-error">{{ $message }}</span> @enderror
            </div>
        </div>
    </section>

    {{-- ==================== 3b. CLINICAL NOTES (OPTIONAL) ==================== --}}
    <section class="form-section" aria-labelledby="section-notes">
        <header class="form-section__head">
            <h3 id="section-notes">Clinical notes <span class="muted">(optional)</span></h3>
            <p>Use these if you need to record a formal assessment or internal notes beyond the IT Client Form.</p>
        </header>

        <div class="form-grid">
            <div class="form-group form-group--full">
                <label for="assessment">Assessment</label>
                <textarea id="assessment" name="assessment" rows="2" class="form-control @error('assessment') is-invalid @enderror" placeholder="Optional. Clinical impression or working diagnosis.">{{ $val('assessment') }}</textarea>
                @error('assessment') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group form-group--full">
                <label for="notes">Internal notes</label>
                <textarea id="notes" name="notes" rows="2" class="form-control @error('notes') is-invalid @enderror" placeholder="Follow-up reminders, context, etc. Not shown to the patient.">{{ $val('notes') }}</textarea>
                @error('notes') <span class="form-error">{{ $message }}</span> @enderror
            </div>
        </div>
    </section>

    {{-- ==================== 4. VISIT META ==================== --}}
    <section class="form-section" aria-labelledby="section-meta">
        <header class="form-section__head">
            <h3 id="section-meta">Visit meta</h3>
            <p>Attribution and workflow status for this encounter.</p>
        </header>

        <div class="form-grid">
            <div class="form-group">
                <label for="attended_by">Attended by</label>
                <select id="attended_by" name="attended_by" class="form-control @error('attended_by') is-invalid @enderror">
                    <option value="">— Current user —</option>
                    @foreach ($staffChoices as $s)
                        <option value="{{ $s->id }}" @selected((string) $val('attended_by') === (string) $s->id)>{{ $s->name }}</option>
                    @endforeach
                </select>
                @error('attended_by') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="status">Status <span class="req">*</span></label>
                <select id="status" name="status" class="form-control @error('status') is-invalid @enderror" required>
                    @foreach (ClinicVisit::STATUSES as $s)
                        <option value="{{ $s }}" @selected($val('status') === $s)>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
                @error('status') <span class="form-error">{{ $message }}</span> @enderror
            </div>
        </div>
    </section>

    <div class="form-actions">
        <a href="{{ $mode === 'edit' ? route("{$area}.visits.show", $visit) : route("{$area}.visits.index") }}" class="btn btn-outline">Cancel</a>
        <button type="submit" class="btn btn-primary">
            {{ $mode === 'edit' ? 'Save changes' : 'Save IT Client Form' }}
        </button>
    </div>
</form>
