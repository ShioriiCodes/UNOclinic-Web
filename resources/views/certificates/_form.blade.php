@php
    use App\Models\ClinicVisit;
    use App\Models\HealthCertificate;
    use App\Models\Patient;

    /**
     * Shared create/edit form for Health Certificates, laid out to mirror
     * the PSU Quezon Campus IT Health Clearance:
     *
     *   1. Certificate information (type, purpose, linked visit, status)
     *   2. Patient information     (auto-filled from the patient record)
     *   3. Vital signs             (pulled read-only from the linked visit)
     *   4. Notes / remarks
     *   5. Approval / release      (admin-only fields, visible to staff but disabled)
     *
     * Expects:
     *   $area             - 'admin' | 'staff'
     *   $certificate      - HealthCertificate (new or existing)
     *   $mode             - 'create' | 'edit'
     *   $patients         - Collection of {id,label}
     *   $visitsByPatient  - Collection of ClinicVisit for selected patient
     */
    $mode     = $mode ?? ($certificate->exists ? 'edit' : 'create');
    $patients = $patients ?? collect();
    $visitsByPatient = $visitsByPatient ?? collect();
    $visitsAllMap    = $visitsAllMap    ?? [];
    $isAdmin  = $area === 'admin';

    $action = $mode === 'edit'
        ? route("{$area}.certificates.update", $certificate)
        : route("{$area}.certificates.store");

    $val = function (string $field, $default = null) use ($certificate) {
        return old($field, data_get($certificate, $field, $default));
    };

    $relatedEventDate = old('related_event_date',
        $certificate->related_event_date?->format('Y-m-d') ?? ''
    );

    $selectedPatientId = (int) ($val('patient_id') ?: 0);
    $selectedPatient   = $selectedPatientId
        ? Patient::find($selectedPatientId)
        : ($mode === 'edit' ? $certificate->patient : null);

    $selectedVisitId = (int) ($val('visit_id') ?: 0);
    $selectedVisit   = $selectedVisitId
        ? ClinicVisit::find($selectedVisitId)
        : ($mode === 'edit' ? $certificate->visit : null);
@endphp

<form method="POST" action="{{ $action }}" class="patient-form it-clearance-form" novalidate>
    @csrf
    @if ($mode === 'edit')
        @method('PATCH')
    @endif

    {{-- ==================== 1. CERTIFICATE INFORMATION ==================== --}}
    <section class="form-section" aria-labelledby="section-cert">
        <header class="form-section__head">
            <h3 id="section-cert">Certificate information</h3>
            <p>Pick the certificate template and, for a Health Clearance, the source clinic visit that provided the vitals.</p>
        </header>

        <div class="form-grid">
            <div class="form-group">
                <label for="certificate_type">Certificate type <span class="req">*</span></label>
                <select id="certificate_type" name="certificate_type" class="form-control @error('certificate_type') is-invalid @enderror" required>
                    @foreach (HealthCertificate::TYPES as $t)
                        <option value="{{ $t }}" @selected($val('certificate_type') === $t)>{{ HealthCertificate::TYPE_LABELS[$t] ?? $t }}</option>
                    @endforeach
                </select>
                @error('certificate_type') <span class="form-error">{{ $message }}</span> @enderror
                <p class="form-hint">Health Clearance ≠ Medical Certificate. They print with different wording and legal weight.</p>
            </div>

            <div class="form-group">
                <label for="status">Status <span class="req">*</span></label>
                <select id="status" name="status" class="form-control @error('status') is-invalid @enderror" required @unless ($isAdmin) data-staff-restricted @endunless>
                    @foreach (HealthCertificate::STATUSES as $s)
                        @php
                            // Staff is only allowed to pick pending/rejected; lock the rest.
                            $disabled = ! $isAdmin && ! in_array($s, [
                                HealthCertificate::STATUS_PENDING,
                                HealthCertificate::STATUS_REJECTED,
                            ], true);
                        @endphp
                        <option value="{{ $s }}" @selected($val('status') === $s) @disabled($disabled)>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
                @error('status') <span class="form-error">{{ $message }}</span> @enderror
                @unless ($isAdmin)
                    <p class="form-hint">Only admins can mark a certificate as Approved or Released.</p>
                @endunless
            </div>

            <div class="form-group form-group--full">
                <label for="purpose">Purpose <span class="req" data-purpose-req>*</span></label>
                <input type="text" id="purpose" name="purpose" value="{{ $val('purpose') }}"
                       class="form-control @error('purpose') is-invalid @enderror"
                       maxlength="255"
                       data-purpose-input
                       placeholder="e.g. OJT Clearance, Fit-to-Study, medical certificate for sports event, etc.">
                @error('purpose') <span class="form-error">{{ $message }}</span> @enderror
                <p class="form-hint">
                    For a Medical Certificate referral: this is the "Medical Certificate needed for ______" line.
                    <span data-purpose-optional-hint hidden>Optional for an IT Health Clearance.</span>
                </p>
            </div>

            <div class="form-group">
                <label for="request_source">Request source</label>
                <select id="request_source" name="request_source" class="form-control @error('request_source') is-invalid @enderror">
                    <option value="">— None —</option>
                    @foreach (HealthCertificate::SOURCES as $s)
                        <option value="{{ $s }}" @selected($val('request_source') === $s)>{{ HealthCertificate::SOURCE_LABELS[$s] ?? $s }}</option>
                    @endforeach
                </select>
                @error('request_source') <span class="form-error">{{ $message }}</span> @enderror
                <p class="form-hint">For Medical Certificates endorsed by the clinic via the paper form, pick <em>Referral for Medical Certificate</em>.</p>
            </div>

            <div class="form-group">
                <label for="related_event_date">Event / activity date</label>
                <input type="date" id="related_event_date" name="related_event_date"
                       value="{{ $relatedEventDate }}"
                       class="form-control @error('related_event_date') is-invalid @enderror">
                @error('related_event_date') <span class="form-error">{{ $message }}</span> @enderror
                <p class="form-hint">"That will be held on ______" on the paper form. Leave blank if not applicable.</p>
            </div>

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

            <div class="form-group form-group--full">
                <label for="visit_id">Linked clinic visit / assessment</label>
                <select id="visit_id" name="visit_id"
                        class="form-control @error('visit_id') is-invalid @enderror"
                        data-visit-select
                        data-current-visit-id="{{ $val('visit_id') }}">
                    <option value="">— No linked visit —</option>
                    @foreach ($visitsByPatient as $v)
                        @php
                            $dateLabel = optional($v->visit_date)->format('M j, Y') ?? '—';
                            $complaint = \Illuminate\Support\Str::limit($v->chief_complaint, 50);
                        @endphp
                        <option value="{{ $v->id }}" @selected((string) $val('visit_id') === (string) $v->id)>
                            {{ $dateLabel }} — {{ $complaint ?: 'No complaint recorded' }}
                        </option>
                    @endforeach
                </select>
                @error('visit_id') <span class="form-error">{{ $message }}</span> @enderror
                <p class="form-hint">If a visit is linked, its BP / pulse / RR / O₂ sat / temperature will be used for the printable clearance.</p>
            </div>
        </div>
    </section>

    {{-- Data map + live-swap enhancement: when the user picks a different
         patient, re-populate the "Linked clinic visit" dropdown from a
         compact JSON map. Pure vanilla JS, no framework, and the form
         still works without JS (the server-rendered options for the
         currently-selected patient remain). --}}
    <script type="application/json" data-visits-map>@json($visitsAllMap)</script>
    <script>
    (function () {
        var patientSel = document.getElementById('patient_id');
        var visitSel   = document.querySelector('[data-visit-select]');
        var mapNode    = document.querySelector('script[data-visits-map]');
        if (!patientSel || !visitSel || !mapNode) return;

        var map;
        try { map = JSON.parse(mapNode.textContent || '{}'); } catch (e) { map = {}; }

        function rebuild(patientId) {
            var current = visitSel.getAttribute('data-current-visit-id') || visitSel.value;
            var visits  = map[patientId] || [];

            // Always start with the "no linked visit" option.
            var html = '<option value="">— No linked visit —</option>';
            for (var i = 0; i < visits.length; i++) {
                var v = visits[i];
                var selected = (String(current) === String(v.id)) ? ' selected' : '';
                html += '<option value="' + v.id + '"' + selected + '>' + escapeHtml(v.label) + '</option>';
            }
            visitSel.innerHTML = html;
        }

        function escapeHtml(s) {
            return String(s).replace(/[&<>"']/g, function (c) {
                return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c];
            });
        }

        patientSel.addEventListener('change', function () {
            // When the patient changes we drop the current visit selection
            // because it might not belong to the newly-chosen patient.
            visitSel.setAttribute('data-current-visit-id', '');
            rebuild(patientSel.value);
        });
    })();

    // Toggle purpose required-ness based on certificate type.
    (function () {
        var typeSel   = document.getElementById('certificate_type');
        var purposeIn = document.querySelector('[data-purpose-input]');
        var purposeReq= document.querySelector('[data-purpose-req]');
        var purposeOpt= document.querySelector('[data-purpose-optional-hint]');
        if (!typeSel || !purposeIn) return;

        var HEALTH_CLEARANCE = 'health_clearance';
        function sync() {
            var isClearance = typeSel.value === HEALTH_CLEARANCE;
            if (isClearance) {
                purposeIn.removeAttribute('required');
                if (purposeReq) purposeReq.setAttribute('hidden', 'hidden');
                if (purposeOpt) purposeOpt.removeAttribute('hidden');
            } else {
                purposeIn.setAttribute('required', 'required');
                if (purposeReq) purposeReq.removeAttribute('hidden');
                if (purposeOpt) purposeOpt.setAttribute('hidden', 'hidden');
            }
        }
        typeSel.addEventListener('change', sync);
        sync();
    })();
    </script>

    {{-- ==================== 2. PATIENT INFORMATION ==================== --}}
    <section class="form-section" aria-labelledby="section-patient">
        <header class="form-section__head">
            <h3 id="section-patient">Patient information</h3>
            <p>Pulled from the patient record — do not re-encode. Update the patient profile if anything looks wrong.</p>
        </header>

        @if ($selectedPatient)
            <div class="patient-summary" aria-label="Selected patient">
                <div class="patient-summary__avatar" aria-hidden="true">{{ $selectedPatient->initials ?: '?' }}</div>
                <dl class="patient-summary__grid">
                    <div><dt>Name</dt><dd>{{ $selectedPatient->full_name }}</dd></div>
                    <div><dt>Age</dt><dd>{{ $selectedPatient->age ?? '—' }}</dd></div>
                    <div><dt>Sex</dt><dd>{{ ucfirst($selectedPatient->sex) }}</dd></div>
                    <div><dt>Program / Year</dt><dd>{{ $selectedPatient->department_or_course ?: '—' }}</dd></div>
                    <div class="patient-summary__full">
                        <dt>Address</dt><dd>{{ $selectedPatient->address ?: '—' }}</dd>
                    </div>
                </dl>
                <a href="{{ route("{$area}.patients.show", $selectedPatient) }}"
                   class="patient-summary__link"
                   target="_blank" rel="noopener">View profile &rarr;</a>
            </div>
        @else
            <p class="form-hint">Identity details will appear here after you pick a patient.</p>
        @endif
    </section>

    {{-- ==================== 3. VITAL SIGNS (from linked visit) ==================== --}}
    <section class="form-section" aria-labelledby="section-vitals">
        <header class="form-section__head">
            <h3 id="section-vitals">Vital signs</h3>
            <p>Read-only. These come from the linked clinic visit. To update them, edit the visit itself.</p>
        </header>

        @if ($selectedVisit)
            <dl class="vital-grid">
                <div><dt>Blood pressure</dt><dd>{{ $selectedVisit->blood_pressure ?: '—' }}</dd></div>
                <div><dt>Pulse rate</dt><dd>{{ $selectedVisit->pulse_rate ?: '—' }}</dd></div>
                <div><dt>Respiratory rate</dt><dd>{{ $selectedVisit->respiratory_rate ?: '—' }}</dd></div>
                <div><dt>O₂ saturation</dt><dd>{{ $selectedVisit->oxygen_saturation ?: '—' }}</dd></div>
                <div><dt>Temperature</dt><dd>{{ $selectedVisit->temperature ?: '—' }}</dd></div>
                <div><dt>Height</dt><dd>{{ $selectedVisit->height ?: '—' }}</dd></div>
                <div><dt>Weight</dt><dd>{{ $selectedVisit->weight ?: '—' }}</dd></div>
                <div><dt>Assessment date</dt><dd>{{ optional($selectedVisit->visit_date)->format('M j, Y') ?? '—' }}</dd></div>
            </dl>
        @else
            <p class="form-hint">No linked visit selected yet. Pick one above to auto-display the vitals captured during assessment.</p>
        @endif
    </section>

    {{-- ==================== 4. NOTES / REMARKS ==================== --}}
    <section class="form-section" aria-labelledby="section-notes">
        <header class="form-section__head">
            <h3 id="section-notes">Notes / remarks</h3>
            <p>Free-text clinician notes that will appear on the certificate or internally on the record.</p>
        </header>

        <div class="form-grid">
            <div class="form-group form-group--full">
                <label for="remarks">Remarks</label>
                <textarea id="remarks" name="remarks" rows="4" class="form-control @error('remarks') is-invalid @enderror" placeholder="Any additional notes for the certificate.">{{ $val('remarks') }}</textarea>
                @error('remarks') <span class="form-error">{{ $message }}</span> @enderror
            </div>
        </div>
    </section>

    {{-- ==================== 5. APPROVAL / RELEASE (admin only) ==================== --}}
    @if ($isAdmin)
        <section class="form-section" aria-labelledby="section-approval">
            <header class="form-section__head">
                <h3 id="section-approval">Approval &amp; release</h3>
                <p>Usually filled in via the Approve/Release buttons on the details page — edit directly only to correct records.</p>
            </header>

            <div class="form-grid">
                <div class="form-group">
                    <label for="approved_at">Approved at</label>
                    <input type="datetime-local" id="approved_at" name="approved_at"
                           value="{{ old('approved_at', optional($certificate->approved_at)->format('Y-m-d\TH:i')) }}"
                           class="form-control @error('approved_at') is-invalid @enderror">
                    @error('approved_at') <span class="form-error">{{ $message }}</span> @enderror
                </div>

                <div class="form-group">
                    <label for="released_at">Released at</label>
                    <input type="datetime-local" id="released_at" name="released_at"
                           value="{{ old('released_at', optional($certificate->released_at)->format('Y-m-d\TH:i')) }}"
                           class="form-control @error('released_at') is-invalid @enderror">
                    @error('released_at') <span class="form-error">{{ $message }}</span> @enderror
                </div>
            </div>
        </section>
    @endif

    {{-- Notice: preserves the legal distinction from a Medical Certificate --}}
    @include('certificates._disclaimer', ['variant' => 'callout'])

    <div class="form-actions">
        <a href="{{ $mode === 'edit' ? route("{$area}.certificates.show", $certificate) : route("{$area}.certificates.index") }}" class="btn btn-outline">Cancel</a>
        <button type="submit" class="btn btn-primary">
            {{ $mode === 'edit' ? 'Save changes' : 'Save certificate' }}
        </button>
    </div>
</form>
