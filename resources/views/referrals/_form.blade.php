@php
    use App\Models\ClinicVisit;
    use App\Models\Patient;
    use App\Models\Referral;

    /**
     * Shared create/edit form for Referrals, laid out to mirror the PSU
     * Quezon Campus "IT Referral for Further Medical Management":
     *
     *   1. Referral information  (patient, linked visit, referred-to, reason, status)
     *   2. Patient information   (auto-filled from the patient record)
     *   3. Visit / consultation  (read-only pull from the linked clinic visit)
     *   4. Follow-up             (follow_up_date, notes)
     *
     * Expects:
     *   $area            - 'admin' | 'staff'
     *   $referral        - Referral model (new or existing)
     *   $mode            - 'create' | 'edit'
     *   $patients        - Collection of {id,label}
     *   $visitsByPatient - Collection of ClinicVisit for selected patient
     */
    $mode     = $mode ?? ($referral->exists ? 'edit' : 'create');
    $patients = $patients ?? collect();
    $visitsByPatient = $visitsByPatient ?? collect();

    $action = $mode === 'edit'
        ? route("{$area}.referrals.update", $referral)
        : route("{$area}.referrals.store");

    $val = function (string $field, $default = null) use ($referral) {
        return old($field, data_get($referral, $field, $default));
    };

    $referralDate = old('referral_date',
        $referral->referral_date?->format('Y-m-d') ?? now()->toDateString()
    );
    $followUpDate = old('follow_up_date',
        $referral->follow_up_date?->format('Y-m-d') ?? ''
    );

    $selectedPatientId = (int) ($val('patient_id') ?: 0);
    $selectedPatient   = $selectedPatientId
        ? Patient::find($selectedPatientId)
        : ($mode === 'edit' ? $referral->patient : null);

    $selectedVisitId = (int) ($val('visit_id') ?: 0);
    $selectedVisit   = $selectedVisitId
        ? ClinicVisit::find($selectedVisitId)
        : ($mode === 'edit' ? $referral->visit : null);
@endphp

<form method="POST" action="{{ $action }}" class="patient-form it-referral-form" novalidate>
    @csrf
    @if ($mode === 'edit')
        @method('PATCH')
    @endif

    {{-- ==================== 1. REFERRAL INFORMATION ==================== --}}
    <section class="form-section" aria-labelledby="section-referral">
        <header class="form-section__head">
            <h3 id="section-referral">Referral information</h3>
            <p>Pick the patient and, when available, the clinic visit whose consultation data produced this referral.</p>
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

            <div class="form-group form-group--full">
                <label for="visit_id">Linked clinic visit</label>
                <select id="visit_id" name="visit_id" class="form-control @error('visit_id') is-invalid @enderror">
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
                <p class="form-hint">If linked, vitals and consultation details are pulled from that visit for the printable referral.</p>
            </div>

            <div class="form-group">
                <label for="referral_date">Referral date <span class="req">*</span></label>
                <input type="date" id="referral_date" name="referral_date" value="{{ $referralDate }}"
                       class="form-control @error('referral_date') is-invalid @enderror" required>
                @error('referral_date') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="status">Status <span class="req">*</span></label>
                <select id="status" name="status" class="form-control @error('status') is-invalid @enderror" required>
                    @foreach (Referral::STATUSES as $s)
                        <option value="{{ $s }}" @selected($val('status') === $s)>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
                @error('status') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group form-group--full">
                <label for="referred_to">Referred to <span class="req">*</span></label>
                <input type="text" id="referred_to" name="referred_to" value="{{ $val('referred_to') }}"
                       class="form-control @error('referred_to') is-invalid @enderror" maxlength="150" required
                       placeholder="e.g. Quezon District Hospital — Internal Medicine">
                @error('referred_to') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group form-group--full">
                <label for="reason">Reason for referral <span class="req">*</span></label>
                <textarea id="reason" name="reason" rows="3"
                          class="form-control @error('reason') is-invalid @enderror" required
                          placeholder="Clinical reason for further medical management.">{{ $val('reason') }}</textarea>
                @error('reason') <span class="form-error">{{ $message }}</span> @enderror
            </div>
        </div>
    </section>

    {{-- ==================== 2. PATIENT INFORMATION ==================== --}}
    <section class="form-section" aria-labelledby="section-patient">
        <header class="form-section__head">
            <h3 id="section-patient">Patient information</h3>
            <p>Pulled from the patient record — update the patient profile if anything looks wrong.</p>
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

    {{-- ==================== 3. VISIT / CONSULTATION SUMMARY ==================== --}}
    <section class="form-section" aria-labelledby="section-visit">
        <header class="form-section__head">
            <h3 id="section-visit">Visit &amp; consultation summary</h3>
            <p>Read-only. Pulled from the linked clinic visit. To edit, open the visit itself.</p>
        </header>

        @if ($selectedVisit)
            <dl class="vital-grid">
                <div><dt>Blood pressure</dt><dd>{{ $selectedVisit->blood_pressure ?: '—' }}</dd></div>
                <div><dt>Height</dt><dd>{{ $selectedVisit->height ?: '—' }}</dd></div>
                <div><dt>Temperature</dt><dd>{{ $selectedVisit->temperature ?: '—' }}</dd></div>
                <div><dt>Weight</dt><dd>{{ $selectedVisit->weight ?: '—' }}</dd></div>
                <div><dt>Pulse rate</dt><dd>{{ $selectedVisit->pulse_rate ?: '—' }}</dd></div>
                <div><dt>O₂ saturation</dt><dd>{{ $selectedVisit->oxygen_saturation ?: '—' }}</dd></div>
                <div><dt>Respiratory rate</dt><dd>{{ $selectedVisit->respiratory_rate ?: '—' }}</dd></div>
                <div><dt>Visit date</dt><dd>{{ optional($selectedVisit->visit_date)->format('M j, Y') ?? '—' }}</dd></div>
            </dl>

            <dl class="detail-grid" style="margin-top:1rem;">
                <div class="detail-grid__full"><dt>Chief complaint</dt><dd>{{ $selectedVisit->chief_complaint ?: '—' }}</dd></div>
                <div class="detail-grid__full"><dt>Action taken</dt><dd>{{ $selectedVisit->action_taken ?: '—' }}</dd></div>
                <div class="detail-grid__full"><dt>Medications given</dt><dd>{{ $selectedVisit->medications_given ?: '—' }}</dd></div>
            </dl>
        @else
            <p class="form-hint">No linked visit selected — vitals and consultation details will be blank on the printable referral.</p>
        @endif
    </section>

    {{-- ==================== 4. FOLLOW-UP ==================== --}}
    <section class="form-section" aria-labelledby="section-followup">
        <header class="form-section__head">
            <h3 id="section-followup">Follow-up</h3>
            <p>Optional — use when a follow-up check-in is expected at the clinic.</p>
        </header>

        <div class="form-grid">
            <div class="form-group">
                <label for="follow_up_date">Follow-up date</label>
                <input type="date" id="follow_up_date" name="follow_up_date" value="{{ $followUpDate }}"
                       class="form-control @error('follow_up_date') is-invalid @enderror">
                @error('follow_up_date') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group form-group--full">
                <label for="notes">Notes</label>
                <textarea id="notes" name="notes" rows="3"
                          class="form-control @error('notes') is-invalid @enderror"
                          placeholder="Internal notes, feedback from the receiving facility, or follow-up reminders.">{{ $val('notes') }}</textarea>
                @error('notes') <span class="form-error">{{ $message }}</span> @enderror
            </div>
        </div>
    </section>

    <div class="form-actions">
        <a href="{{ $mode === 'edit' ? route("{$area}.referrals.show", $referral) : route("{$area}.referrals.index") }}" class="btn btn-outline">Cancel</a>
        <button type="submit" class="btn btn-primary">
            {{ $mode === 'edit' ? 'Save changes' : 'Save referral' }}
        </button>
    </div>
</form>
