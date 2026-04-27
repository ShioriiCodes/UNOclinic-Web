@php
    use App\Models\PatientAllergy;
    use App\Models\PatientConsent;

    /**
     * Student Health Record sub-sections on the patient show page.
     *
     * Expects:
     *   $patient            - Patient (with eager-loaded relations)
     *   $area               - 'admin' | 'staff'
     *   $readOnly           - bool, default false (true for client my-record)
     *   $recentMonitorings  - Collection of PatientHealthMonitoring (latest first)
     *   $medicalConditions  - Collection of MedicalCondition for the add-form dropdown
     */
    $readOnly          = $readOnly ?? false;
    $recentMonitorings = $recentMonitorings ?? collect();
    $medicalConditions = $medicalConditions ?? collect();

    // Route helpers — only resolve if the route is defined (client area has none).
    $routeFor = function (string $name, array $params = []) use ($area) {
        $full = "{$area}.{$name}";
        return \Illuminate\Support\Facades\Route::has($full)
            ? route($full, $params)
            : null;
    };

    $latestConsent = $patient->consents?->first();
@endphp

{{-- ==================== PARENTS ==================== --}}
<section id="parents" class="panel-card panel-card--full patient-shr" aria-labelledby="p-parents" style="margin-top:1.25rem;">
    <header class="panel-card__header">
        <div>
            <h2 id="p-parents">Parent information</h2>
            <p class="sub">Section B of the Student Health Record form.</p>
        </div>
    </header>

    <div class="panel-card__body">
        @if ($patient->parents->isEmpty())
            <p class="text-secondary" style="margin:0 0 .75rem;">No parent records on file yet.</p>
        @else
            <ul class="shr-list">
                @foreach ($patient->parents as $p)
                    <li class="shr-list__item">
                        <div class="shr-list__body">
                            <div class="shr-list__title">{{ $p->name }} <span class="shr-list__tag">{{ $p->relationship_to_student ?: 'Parent' }}</span></div>
                            <div class="shr-list__meta">
                                @if ($p->contact_number) <span>{{ $p->contact_number }}</span> @endif
                                @if ($p->occupation)     <span>{{ $p->occupation }}</span>      @endif
                                @if ($p->address)        <span>{{ $p->address }}</span>         @endif
                            </div>
                        </div>
                        @unless ($readOnly)
                            @if ($url = $routeFor('patients.parents.destroy', [$patient, $p]))
                                <form method="POST" action="{{ $url }}" class="shr-list__action">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-outline btn-sm"
                                            data-confirm="Remove {{ $p->name }} from this record?"
                                            data-confirm-title="Remove parent?"
                                            data-confirm-tone="danger">Remove</button>
                                </form>
                            @endif
                        @endunless
                    </li>
                @endforeach
            </ul>
        @endif

        @unless ($readOnly)
            @if ($url = $routeFor('patients.parents.store', [$patient]))
                <details class="shr-addrow">
                    <summary>+ Add parent</summary>
                    <form method="POST" action="{{ $url }}" class="shr-addrow__form">
                        @csrf
                        <div class="form-grid">
                            <div class="form-group"><label>Name <span class="req">*</span></label><input type="text" name="name" class="form-control" maxlength="150" required></div>
                            <div class="form-group"><label>Relationship</label><input type="text" name="relationship_to_student" class="form-control" maxlength="60" placeholder="Mother, Father…"></div>
                            <div class="form-group"><label>Contact number</label><input type="tel" name="contact_number" class="form-control" maxlength="30"></div>
                            <div class="form-group"><label>Occupation</label><input type="text" name="occupation" class="form-control" maxlength="120"></div>
                            <div class="form-group form-group--full"><label>Address</label><input type="text" name="address" class="form-control" maxlength="255"></div>
                        </div>
                        <div class="form-actions form-actions--inline">
                            <button type="submit" class="btn btn-primary btn-sm">Save parent</button>
                        </div>
                    </form>
                </details>
            @endif
        @endunless
    </div>
</section>

{{-- ==================== GUARDIANS ==================== --}}
<section id="guardians" class="panel-card panel-card--full patient-shr" aria-labelledby="p-guardians" style="margin-top:1.25rem;">
    <header class="panel-card__header">
        <div>
            <h2 id="p-guardians">Guardian information</h2>
            <p class="sub">Section C of the Student Health Record form.</p>
        </div>
    </header>

    <div class="panel-card__body">
        @if ($patient->guardians->isEmpty())
            <p class="text-secondary" style="margin:0 0 .75rem;">No guardian records on file yet.</p>
        @else
            <ul class="shr-list">
                @foreach ($patient->guardians as $g)
                    <li class="shr-list__item">
                        <div class="shr-list__body">
                            <div class="shr-list__title">{{ $g->name }} <span class="shr-list__tag">{{ $g->relationship_to_student ?: 'Guardian' }}</span></div>
                            <div class="shr-list__meta">
                                @if ($g->contact_number) <span>{{ $g->contact_number }}</span> @endif
                                @if ($g->occupation)     <span>{{ $g->occupation }}</span>      @endif
                                @if ($g->address)        <span>{{ $g->address }}</span>         @endif
                            </div>
                        </div>
                        @unless ($readOnly)
                            @if ($url = $routeFor('patients.guardians.destroy', [$patient, $g]))
                                <form method="POST" action="{{ $url }}" class="shr-list__action">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-outline btn-sm"
                                            data-confirm="Remove {{ $g->name }} from this record?"
                                            data-confirm-title="Remove guardian?"
                                            data-confirm-tone="danger">Remove</button>
                                </form>
                            @endif
                        @endunless
                    </li>
                @endforeach
            </ul>
        @endif

        @unless ($readOnly)
            @if ($url = $routeFor('patients.guardians.store', [$patient]))
                <details class="shr-addrow">
                    <summary>+ Add guardian</summary>
                    <form method="POST" action="{{ $url }}" class="shr-addrow__form">
                        @csrf
                        <div class="form-grid">
                            <div class="form-group"><label>Name <span class="req">*</span></label><input type="text" name="name" class="form-control" maxlength="150" required></div>
                            <div class="form-group"><label>Relationship</label><input type="text" name="relationship_to_student" class="form-control" maxlength="60"></div>
                            <div class="form-group"><label>Contact number</label><input type="tel" name="contact_number" class="form-control" maxlength="30"></div>
                            <div class="form-group"><label>Occupation</label><input type="text" name="occupation" class="form-control" maxlength="120"></div>
                            <div class="form-group form-group--full"><label>Address</label><input type="text" name="address" class="form-control" maxlength="255"></div>
                        </div>
                        <div class="form-actions form-actions--inline">
                            <button type="submit" class="btn btn-primary btn-sm">Save guardian</button>
                        </div>
                    </form>
                </details>
            @endif
        @endunless
    </div>
</section>

{{-- ==================== MEDICAL HISTORY ==================== --}}
<section id="history" class="panel-card panel-card--full patient-shr" aria-labelledby="p-history" style="margin-top:1.25rem;">
    <header class="panel-card__header">
        <div>
            <h2 id="p-history">Medical history</h2>
            <p class="sub">Section D — illness checklist from the Student Health Record.</p>
        </div>
    </header>

    <div class="panel-card__body">
        @if ($patient->medicalHistories->isEmpty())
            <p class="text-secondary" style="margin:0 0 .75rem;">No conditions recorded.</p>
        @else
            <ul class="shr-list">
                @foreach ($patient->medicalHistories as $h)
                    <li class="shr-list__item">
                        <div class="shr-list__body">
                            <div class="shr-list__title">
                                {{ $h->condition?->name ?? 'Unknown condition' }}
                                @if ($h->date_occurred)
                                    <span class="shr-list__tag">{{ $h->date_occurred->format('M Y') }}</span>
                                @endif
                            </div>
                            @if ($h->notes)
                                <div class="shr-list__meta"><span>{{ $h->notes }}</span></div>
                            @endif
                        </div>
                        @unless ($readOnly)
                            @if ($url = $routeFor('patients.history.destroy', [$patient, $h]))
                                <form method="POST" action="{{ $url }}" class="shr-list__action">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-outline btn-sm"
                                            data-confirm="Remove this condition from the record?"
                                            data-confirm-title="Remove condition?"
                                            data-confirm-tone="danger">Remove</button>
                                </form>
                            @endif
                        @endunless
                    </li>
                @endforeach
            </ul>
        @endif

        @unless ($readOnly)
            @if ($url = $routeFor('patients.history.store', [$patient]))
                <details class="shr-addrow">
                    <summary>+ Add condition</summary>
                    <form method="POST" action="{{ $url }}" class="shr-addrow__form">
                        @csrf
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Condition <span class="req">*</span></label>
                                <select name="medical_condition_id" class="form-control" required>
                                    <option value="">— Select —</option>
                                    @foreach ($medicalConditions as $c)
                                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Date occurred</label>
                                <input type="date" name="date_occurred" class="form-control" max="{{ now()->toDateString() }}">
                            </div>
                            <div class="form-group form-group--full">
                                <label>Notes</label>
                                <input type="text" name="notes" class="form-control" maxlength="500" placeholder="Any relevant detail">
                            </div>
                        </div>
                        <div class="form-actions form-actions--inline">
                            <button type="submit" class="btn btn-primary btn-sm">Save condition</button>
                        </div>
                    </form>
                </details>
            @endif
        @endunless
    </div>
</section>

{{-- ==================== ALLERGIES ==================== --}}
<section id="allergies" class="panel-card panel-card--full patient-shr" aria-labelledby="p-allergies" style="margin-top:1.25rem;">
    <header class="panel-card__header">
        <div>
            <h2 id="p-allergies">Allergies</h2>
            <p class="sub">Section F — food, medicine, or other allergens.</p>
        </div>
    </header>

    <div class="panel-card__body">
        @if ($patient->patientAllergies->isEmpty())
            <p class="text-secondary" style="margin:0 0 .75rem;">No allergies on file.</p>
        @else
            <ul class="shr-list">
                @foreach ($patient->patientAllergies as $a)
                    <li class="shr-list__item">
                        <div class="shr-list__body">
                            <div class="shr-list__title">
                                {{ $a->allergy_name_or_description }}
                                <span class="shr-list__tag shr-tag--{{ $a->allergy_type }}">{{ $a->type_label }}</span>
                                @if ($a->severity)
                                    <span class="shr-list__tag">{{ ucfirst($a->severity) }}</span>
                                @endif
                            </div>
                        </div>
                        @unless ($readOnly)
                            @if ($url = $routeFor('patients.allergies.destroy', [$patient, $a]))
                                <form method="POST" action="{{ $url }}" class="shr-list__action">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-outline btn-sm"
                                            data-confirm="Remove this allergy?"
                                            data-confirm-title="Remove allergy?"
                                            data-confirm-tone="danger">Remove</button>
                                </form>
                            @endif
                        @endunless
                    </li>
                @endforeach
            </ul>
        @endif

        @unless ($readOnly)
            @if ($url = $routeFor('patients.allergies.store', [$patient]))
                <details class="shr-addrow">
                    <summary>+ Add allergy</summary>
                    <form method="POST" action="{{ $url }}" class="shr-addrow__form">
                        @csrf
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Type <span class="req">*</span></label>
                                <select name="allergy_type" class="form-control" required>
                                    <option value="">— Select —</option>
                                    @foreach (PatientAllergy::TYPES as $t)
                                        <option value="{{ $t }}">{{ PatientAllergy::TYPE_LABELS[$t] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Severity</label>
                                <input type="text" name="severity" class="form-control" maxlength="30" placeholder="mild / moderate / severe">
                            </div>
                            <div class="form-group form-group--full">
                                <label>Allergen / description <span class="req">*</span></label>
                                <input type="text" name="allergy_name_or_description" class="form-control" maxlength="255" required placeholder="e.g. peanuts, penicillin">
                            </div>
                        </div>
                        <div class="form-actions form-actions--inline">
                            <button type="submit" class="btn btn-primary btn-sm">Save allergy</button>
                        </div>
                    </form>
                </details>
            @endif
        @endunless
    </div>
</section>

{{-- ==================== MEDICATIONS ==================== --}}
<section id="medications" class="panel-card panel-card--full patient-shr" aria-labelledby="p-medications" style="margin-top:1.25rem;">
    <header class="panel-card__header">
        <div>
            <h2 id="p-medications">Medications taken regularly</h2>
            <p class="sub">Section E — long-term maintenance medications.</p>
        </div>
    </header>

    <div class="panel-card__body">
        @if ($patient->medications->isEmpty())
            <p class="text-secondary" style="margin:0 0 .75rem;">No regular medications on file.</p>
        @else
            <ul class="shr-list">
                @foreach ($patient->medications as $m)
                    <li class="shr-list__item">
                        <div class="shr-list__body">
                            <div class="shr-list__title">
                                {{ $m->medication_name_or_description }}
                                @if ($m->dosage)   <span class="shr-list__tag">{{ $m->dosage }}</span>   @endif
                                @if ($m->frequency)<span class="shr-list__tag">{{ $m->frequency }}</span>@endif
                            </div>
                            @if ($m->notes)
                                <div class="shr-list__meta"><span>{{ $m->notes }}</span></div>
                            @endif
                        </div>
                        @unless ($readOnly)
                            @if ($url = $routeFor('patients.medications.destroy', [$patient, $m]))
                                <form method="POST" action="{{ $url }}" class="shr-list__action">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-outline btn-sm"
                                            data-confirm="Remove this medication?"
                                            data-confirm-title="Remove medication?"
                                            data-confirm-tone="danger">Remove</button>
                                </form>
                            @endif
                        @endunless
                    </li>
                @endforeach
            </ul>
        @endif

        @unless ($readOnly)
            @if ($url = $routeFor('patients.medications.store', [$patient]))
                <details class="shr-addrow">
                    <summary>+ Add medication</summary>
                    <form method="POST" action="{{ $url }}" class="shr-addrow__form">
                        @csrf
                        <div class="form-grid">
                            <div class="form-group form-group--full">
                                <label>Medication <span class="req">*</span></label>
                                <input type="text" name="medication_name_or_description" class="form-control" maxlength="255" required>
                            </div>
                            <div class="form-group"><label>Dosage</label><input type="text" name="dosage" class="form-control" maxlength="120" placeholder="e.g. 500 mg"></div>
                            <div class="form-group"><label>Frequency</label><input type="text" name="frequency" class="form-control" maxlength="120" placeholder="e.g. twice daily"></div>
                            <div class="form-group form-group--full"><label>Notes</label><input type="text" name="notes" class="form-control" maxlength="500"></div>
                        </div>
                        <div class="form-actions form-actions--inline">
                            <button type="submit" class="btn btn-primary btn-sm">Save medication</button>
                        </div>
                    </form>
                </details>
            @endif
        @endunless
    </div>
</section>

{{-- ==================== HOSPITALIZATIONS ==================== --}}
<section id="hospitalizations" class="panel-card panel-card--full patient-shr" aria-labelledby="p-hosp" style="margin-top:1.25rem;">
    <header class="panel-card__header">
        <div>
            <h2 id="p-hosp">Hospitalization history</h2>
            <p class="sub">Section G — previous hospital admissions.</p>
        </div>
    </header>

    <div class="panel-card__body">
        @if ($patient->hospitalizations->isEmpty())
            <p class="text-secondary" style="margin:0 0 .75rem;">No hospitalizations recorded.</p>
        @else
            <ul class="shr-list">
                @foreach ($patient->hospitalizations as $hosp)
                    <li class="shr-list__item">
                        <div class="shr-list__body">
                            <div class="shr-list__title">
                                {{ $hosp->description }}
                                @if ($hosp->hospitalization_date)
                                    <span class="shr-list__tag">{{ $hosp->hospitalization_date->format('M j, Y') }}</span>
                                @endif
                            </div>
                            <div class="shr-list__meta">
                                @if ($hosp->hospital_name) <span>{{ $hosp->hospital_name }}</span> @endif
                                @if ($hosp->notes)         <span>{{ $hosp->notes }}</span>         @endif
                            </div>
                        </div>
                        @unless ($readOnly)
                            @if ($url = $routeFor('patients.hospitalizations.destroy', [$patient, $hosp]))
                                <form method="POST" action="{{ $url }}" class="shr-list__action">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-outline btn-sm"
                                            data-confirm="Remove this hospitalization record?"
                                            data-confirm-title="Remove hospitalization?"
                                            data-confirm-tone="danger">Remove</button>
                                </form>
                            @endif
                        @endunless
                    </li>
                @endforeach
            </ul>
        @endif

        @unless ($readOnly)
            @if ($url = $routeFor('patients.hospitalizations.store', [$patient]))
                <details class="shr-addrow">
                    <summary>+ Add hospitalization</summary>
                    <form method="POST" action="{{ $url }}" class="shr-addrow__form">
                        @csrf
                        <div class="form-grid">
                            <div class="form-group form-group--full">
                                <label>Description <span class="req">*</span></label>
                                <input type="text" name="description" class="form-control" maxlength="255" required placeholder="Reason / diagnosis">
                            </div>
                            <div class="form-group">
                                <label>Date</label>
                                <input type="date" name="hospitalization_date" class="form-control" max="{{ now()->toDateString() }}">
                            </div>
                            <div class="form-group">
                                <label>Hospital</label>
                                <input type="text" name="hospital_name" class="form-control" maxlength="150">
                            </div>
                            <div class="form-group form-group--full">
                                <label>Notes</label>
                                <input type="text" name="notes" class="form-control" maxlength="500">
                            </div>
                        </div>
                        <div class="form-actions form-actions--inline">
                            <button type="submit" class="btn btn-primary btn-sm">Save hospitalization</button>
                        </div>
                    </form>
                </details>
            @endif
        @endunless
    </div>
</section>

{{-- ==================== CONSENT ==================== --}}
<section id="consent" class="panel-card panel-card--full patient-shr" aria-labelledby="p-consent" style="margin-top:1.25rem;">
    <header class="panel-card__header">
        <div>
            <h2 id="p-consent">Data Subject Consent</h2>
            <p class="sub">Section H — declaration and data privacy acknowledgement.</p>
        </div>
    </header>

    <div class="panel-card__body">
        @if ($latestConsent && $latestConsent->isAcknowledged())
            <div class="consent-card consent-card--ok">
                <span class="consent-card__badge">Acknowledged</span>
                <div class="consent-card__body">
                    <p class="consent-card__signed">
                        Signed by <strong>{{ $latestConsent->signed_name }}</strong>
                        on {{ $latestConsent->signed_at?->format('F j, Y g:i A') ?? '—' }}
                    </p>
                    @if ($latestConsent->consent_text)
                        <details class="consent-card__text">
                            <summary>View consent statement</summary>
                            <p>{{ $latestConsent->consent_text }}</p>
                        </details>
                    @endif
                </div>
            </div>
        @else
            <div class="consent-card consent-card--missing">
                <span class="consent-card__badge consent-card__badge--warn">Not on file</span>
                <p class="consent-card__body">
                    No Student Health Record consent has been recorded for this patient.
                    It can be captured when the record is created or re-captured via the form.
                </p>
            </div>
        @endif
    </div>
</section>

{{-- ==================== HEALTH MONITORING ==================== --}}
<section id="monitoring" class="panel-card panel-card--full patient-shr" aria-labelledby="p-monitoring" style="margin-top:1.25rem;">
    <header class="panel-card__header">
        <div>
            <h2 id="p-monitoring">Periodic health monitoring</h2>
            <p class="sub">Section I — scheduled vitals snapshots (separate from complaint-driven visits).</p>
        </div>
        @unless ($readOnly)
            @if ($url = $routeFor('patients.monitorings.create', [$patient]))
                <div class="visit-history__actions">
                    <a href="{{ $url }}" class="btn btn-accent btn-sm">+ New entry</a>
                </div>
            @endif
        @endunless
    </header>

    <div class="panel-card__body">
        @if ($recentMonitorings->isEmpty())
            <p class="text-secondary" style="margin:0;">No monitoring entries yet.</p>
        @else
            <div class="table-responsive">
                <table class="monitoring-table">
                    <thead>
                        <tr>
                            <th scope="col">Date</th>
                            <th scope="col">BP</th>
                            <th scope="col">PR</th>
                            <th scope="col">RR</th>
                            <th scope="col">Temp</th>
                            <th scope="col">H (cm)</th>
                            <th scope="col">W (kg)</th>
                            <th scope="col">BMI</th>
                            <th scope="col">Remarks</th>
                            @unless ($readOnly) <th scope="col" class="monitoring-table__actions">Actions</th> @endunless
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentMonitorings as $mon)
                            <tr>
                                <td>{{ $mon->monitoring_date?->format('M j, Y') ?? '—' }}</td>
                                <td>{{ $mon->blood_pressure ?: '—' }}</td>
                                <td>{{ $mon->pulse_rate ?: '—' }}</td>
                                <td>{{ $mon->respiratory_rate ?: '—' }}</td>
                                <td>{{ $mon->temperature ?: '—' }}</td>
                                <td>{{ $mon->height ? number_format((float) $mon->height, 1) : '—' }}</td>
                                <td>{{ $mon->weight ? number_format((float) $mon->weight, 1) : '—' }}</td>
                                <td>
                                    @if ($mon->body_mass_index !== null)
                                        {{ number_format((float) $mon->body_mass_index, 2) }}
                                        @if ($mon->bmi_label)
                                            <span class="bmi-pill bmi-pill--{{ \Illuminate\Support\Str::slug($mon->bmi_label) }}">{{ $mon->bmi_label }}</span>
                                        @endif
                                    @else — @endif
                                </td>
                                <td>{{ $mon->remarks ? \Illuminate\Support\Str::limit($mon->remarks, 60) : '—' }}</td>
                                @unless ($readOnly)
                                    <td class="monitoring-table__actions">
                                        @if ($editUrl = $routeFor('patients.monitorings.edit', [$patient, $mon]))
                                            <a href="{{ $editUrl }}" class="btn btn-outline btn-sm">Edit</a>
                                        @endif
                                        @if ($delUrl = $routeFor('patients.monitorings.destroy', [$patient, $mon]))
                                            <form method="POST" action="{{ $delUrl }}" style="display:inline;">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-outline btn-sm"
                                                        data-confirm="Remove this monitoring entry?"
                                                        data-confirm-title="Remove entry?"
                                                        data-confirm-tone="danger">Delete</button>
                                            </form>
                                        @endif
                                    </td>
                                @endunless
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</section>
