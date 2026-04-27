@php
    /**
     * Shared detail view body for a clinic visit. Used by both the
     * admin/staff show page AND the client's my-visits/{visit} page.
     *
     * Expects:
     *   $visit      - ClinicVisit (with patient + attendant eager-loaded)
     *   $clientView - bool (true = render as client-safe, no patient actions)
     *   $area       - optional, used to build patient links (admin|staff)
     */
    $visit      = $visit;
    $clientView = $clientView ?? false;
    $area       = $area ?? null;
    $patient    = $visit->patient;
@endphp

<article class="visit-profile" aria-label="Visit details">
    {{-- Header: patient + date/time + status --}}
    <header class="visit-profile__header">
        <div class="visit-profile__avatar" aria-hidden="true">
            {{ $patient?->initials ?: '?' }}
        </div>
        <div class="visit-profile__body">
            <div class="visit-profile__meta">
                @if ($patient)
                    <span class="type-pill type-pill--{{ $patient->patient_type }}">{{ ucfirst($patient->patient_type) }}</span>
                @endif
                <span class="status-pill status-pill--{{ $visit->status }}">{{ $visit->status_label }}</span>
            </div>

            @if ($patient)
                @if (! $clientView && $area)
                    <h1 class="visit-profile__name">
                        <a href="{{ route("{$area}.patients.show", $patient) }}">{{ $patient->full_name }}</a>
                    </h1>
                @else
                    <h1 class="visit-profile__name">{{ $patient->full_name }}</h1>
                @endif
            @else
                <h1 class="visit-profile__name">Unknown patient</h1>
            @endif

            <p class="visit-profile__sub">
                <strong>{{ optional($visit->visit_date)->format('l, F j, Y') }}</strong>
                @if ($visit->visit_time)
                    &middot; {{ \Illuminate\Support\Carbon::parse($visit->visit_time)->format('g:i A') }}
                @endif
                @if ($visit->attendant)
                    &middot; Attended by <strong>{{ $visit->attendant->name }}</strong>
                @endif
            </p>
        </div>
    </header>

    {{-- Client information (IT Client Form, section 1) --}}
    @if ($patient)
        <section class="panel-card" aria-labelledby="v-client">
            <header class="panel-card__header">
                <h2 id="v-client">Client information</h2>
                <p class="sub">Identity details pulled from the patient record.</p>
            </header>
            <div class="panel-card__body">
                <dl class="detail-grid detail-grid--client">
                    <div class="detail-row"><dt>Name</dt><dd>{{ $patient->full_name }}</dd></div>
                    <div class="detail-row"><dt>Age</dt><dd>{{ $patient->age ?? '—' }}</dd></div>
                    <div class="detail-row"><dt>Sex</dt><dd>{{ ucfirst($patient->sex) }}</dd></div>
                    <div class="detail-row"><dt>Program / Year</dt><dd>{{ $patient->department_or_course ?: '—' }}</dd></div>
                    <div class="detail-row detail-row--full"><dt>Address</dt><dd>{{ $patient->address ?: '—' }}</dd></div>
                </dl>
            </div>
        </section>
    @endif

    {{-- Main info grid --}}
    <div class="profile-grid">
        <section class="panel-card" aria-labelledby="v-consult">
            <header class="panel-card__header">
                <h2 id="v-consult">Consultation details</h2>
                <p class="sub">As recorded on the IT Client Form.</p>
            </header>
            <div class="panel-card__body">
                <dl class="detail-grid">
                    <div class="detail-row detail-row--full">
                        <dt>Chief complaint</dt>
                        <dd>{!! nl2br(e($visit->chief_complaint)) !!}</dd>
                    </div>
                    <div class="detail-row detail-row--full">
                        <dt>Action taken</dt>
                        <dd>{!! $visit->action_taken ? nl2br(e($visit->action_taken)) : '—' !!}</dd>
                    </div>
                    <div class="detail-row detail-row--full">
                        <dt>Medications given</dt>
                        <dd>{!! $visit->medications_given ? nl2br(e($visit->medications_given)) : '—' !!}</dd>
                    </div>
                    <div class="detail-row detail-row--full">
                        <dt>Health teachings</dt>
                        <dd>{!! $visit->health_teachings ? nl2br(e($visit->health_teachings)) : '—' !!}</dd>
                    </div>

                    @if ($visit->assessment)
                        <div class="detail-row detail-row--full">
                            <dt>Assessment</dt>
                            <dd>{!! nl2br(e($visit->assessment)) !!}</dd>
                        </div>
                    @endif
                    @if ($visit->treatment)
                        <div class="detail-row detail-row--full">
                            <dt>Treatment <span class="muted">(legacy)</span></dt>
                            <dd>{!! nl2br(e($visit->treatment)) !!}</dd>
                        </div>
                    @endif
                    @if (! $clientView && $visit->notes)
                        <div class="detail-row detail-row--full">
                            <dt>Internal notes</dt>
                            <dd>{!! nl2br(e($visit->notes)) !!}</dd>
                        </div>
                    @endif
                </dl>
            </div>
        </section>

        <section class="panel-card" aria-labelledby="v-vitals">
            <header class="panel-card__header">
                <h2 id="v-vitals">Vital signs</h2>
                <p class="sub">Recorded at the time of the visit.</p>
            </header>
            <div class="panel-card__body">
                @php
                    // Ordered to match the PSU IT Client Form column order.
                    $vitals = [
                        'BP'                => $visit->blood_pressure,
                        'Height'            => $visit->height,
                        'Temperature'       => $visit->temperature,
                        'Weight'            => $visit->weight,
                        'Pulse rate'        => $visit->pulse_rate,
                        'Oxygen saturation' => $visit->oxygen_saturation,
                        'Respiratory rate'  => $visit->respiratory_rate,
                    ];
                    $hasVitals = collect($vitals)->filter(fn ($v) => filled($v))->isNotEmpty();
                @endphp

                @if ($hasVitals)
                    <div class="vitals-grid">
                        @foreach ($vitals as $label => $value)
                            <div class="vitals-grid__item">
                                <span class="vitals-grid__label">{{ $label }}</span>
                                <span class="vitals-grid__value">{{ $value ?: '—' }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-secondary">No vital signs recorded for this visit.</p>
                @endif
            </div>
        </section>
    </div>

    @if (! $clientView)
        {{-- ===== Printable IT Client Form preview =====
             Mirrors the paper PSU QUEZON IT Client Form so staff can print
             the digital record directly. Reuses the .cert-preview design
             system used by Health Clearance / Medical Certificate, with a
             small `cert-preview--client` modifier for the visit-specific
             consultation section. --}}
        <section id="it-client-form-print"
                 class="panel-card panel-card--full cert-preview cert-preview--client"
                 aria-labelledby="v-print">
            <header class="panel-card__header">
                <div>
                    <h2 id="v-print">IT Client Form preview</h2>
                    <p class="sub">Print-ready layout of this visit for the clinic's paper trail.</p>
                </div>
                <span class="cert-preview__watermark" aria-hidden="true">PSU QUEZON</span>
            </header>

            <article class="cert-preview__paper" aria-label="IT Client Form preview">
                <header class="cert-preview__head">
                    <p class="cert-preview__eyebrow">Palawan State University — Quezon Campus Medical Clinic</p>
                    <h3 class="cert-preview__title">IT CLIENT FORM</h3>
                    <p class="cert-preview__meta">
                        Date:
                        <strong>{{ optional($visit->visit_date)->format('F j, Y') ?: '—' }}</strong>
                        @if ($visit->visit_time)
                            &middot; {{ \Illuminate\Support\Carbon::parse($visit->visit_time)->format('g:i A') }}
                        @endif
                    </p>
                </header>

                <div class="cert-preview__body">
                    <dl class="cert-preview__vitals cert-preview__ident">
                        <div><dt>Name</dt><dd>{{ $patient?->full_name ?: '—' }}</dd></div>
                        <div><dt>Age</dt><dd>{{ $patient?->age ?? '—' }}</dd></div>
                        <div><dt>Sex</dt><dd>{{ $patient ? ucfirst($patient->sex) : '—' }}</dd></div>
                        <div><dt>Program / Year</dt><dd>{{ $patient?->department_or_course ?: '—' }}</dd></div>
                        <div class="cert-preview__ident-full"><dt>Address</dt><dd>{{ $patient?->address ?: '—' }}</dd></div>
                    </dl>

                    <h4 class="cert-preview__section">Vital signs</h4>
                    <dl class="cert-preview__vitals">
                        <div><dt>BP</dt><dd>{{ $visit->blood_pressure ?: '—' }}</dd></div>
                        <div><dt>Height</dt><dd>{{ $visit->height ?: '—' }}</dd></div>
                        <div><dt>Temperature</dt><dd>{{ $visit->temperature ?: '—' }}</dd></div>
                        <div><dt>Weight</dt><dd>{{ $visit->weight ?: '—' }}</dd></div>
                        <div><dt>Pulse rate</dt><dd>{{ $visit->pulse_rate ?: '—' }}</dd></div>
                        <div><dt>O₂ sat</dt><dd>{{ $visit->oxygen_saturation ?: '—' }}</dd></div>
                        <div><dt>Resp. rate</dt><dd>{{ $visit->respiratory_rate ?: '—' }}</dd></div>
                    </dl>

                    <h4 class="cert-preview__section">Consultation</h4>
                    <dl class="client-form__consult">
                        <div>
                            <dt>Chief complaint</dt>
                            <dd>{!! nl2br(e($visit->chief_complaint ?: '—')) !!}</dd>
                        </div>
                        <div>
                            <dt>Action taken</dt>
                            <dd>{!! $visit->action_taken ? nl2br(e($visit->action_taken)) : '—' !!}</dd>
                        </div>
                        <div>
                            <dt>Medications given</dt>
                            <dd>{!! $visit->medications_given ? nl2br(e($visit->medications_given)) : '—' !!}</dd>
                        </div>
                        <div>
                            <dt>Health teachings</dt>
                            <dd>{!! $visit->health_teachings ? nl2br(e($visit->health_teachings)) : '—' !!}</dd>
                        </div>
                    </dl>
                </div>

                <footer class="cert-preview__foot">
                    <div class="cert-preview__sig">
                        <span class="cert-preview__sig-line"></span>
                        <p class="cert-preview__sig-label">
                            {{ $visit->attendant?->name ?: 'Attended by' }}<br>
                            <span class="muted">Cluster Nurse / Attending</span>
                        </p>
                    </div>
                </footer>
            </article>
        </section>

        <aside class="audit-meta" aria-label="Audit meta">
            Created {{ $visit->created_at?->format('M j, Y g:i A') }}
            @if ($visit->updated_at && $visit->updated_at->gt($visit->created_at))
                &middot; Last updated {{ $visit->updated_at?->diffForHumans() }}
            @endif
        </aside>
    @endif
</article>
