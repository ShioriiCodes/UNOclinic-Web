@php
    /**
     * Shared details view for a single Health Certificate.
     * Reused by admin/staff show pages and by the client self-view.
     *
     * Expects:
     *   $certificate - HealthCertificate (loaded with patient, visit, requester, approver)
     *   $clientView  - bool  (default false) — hide staff-only controls if true
     *   $area        - 'admin'|'staff'|'client' (only used when $clientView is false)
     */
    $clientView  = $clientView ?? false;
    $area        = $area       ?? 'admin';
    $patient     = $certificate->patient;
    $visit       = $certificate->visit;
    $isClearance = $certificate->isHealthClearance();
    $isMedCert   = $certificate->isMedicalCertificate();
    $isMCReferral = $certificate->isReferralForMedicalCertificate();
    $isReleased  = $certificate->status === \App\Models\HealthCertificate::STATUS_RELEASED;
    $dlEnabler   = $certificate->relationLoaded('downloadEnabledBy')
        ? $certificate->getRelation('downloadEnabledBy')
        : null;
    $canClientDownload = $clientView
        && $isReleased
        && (bool) $certificate->is_downloadable;
    $clientDlRoute = 'client.certificates.download';
@endphp

<div class="profile-grid">

    {{-- Full-width patient summary --}}
    @if ($patient)
        <section class="panel-card panel-card--full detail-grid--client" aria-labelledby="d-client">
            <header class="panel-card__header">
                <div>
                    <h2 id="d-client">Patient</h2>
                    <p class="sub">Identity pulled from the patient record.</p>
                </div>
                @if (! $clientView)
                    <a href="{{ route("{$area}.patients.show", $patient) }}" class="btn btn-outline btn-sm">Open profile</a>
                @endif
            </header>
            <dl class="detail-grid">
                <div><dt>Name</dt><dd>{{ $patient->full_name }}</dd></div>
                <div><dt>Age</dt><dd>{{ $patient->age ?? '—' }}</dd></div>
                <div><dt>Sex</dt><dd>{{ ucfirst($patient->sex) }}</dd></div>
                <div><dt>Program / Year</dt><dd>{{ $patient->department_or_course ?: '—' }}</dd></div>
                <div class="detail-grid__full"><dt>Address</dt><dd>{{ $patient->address ?: '—' }}</dd></div>
            </dl>
        </section>
    @endif

    {{-- Certificate meta --}}
    <section class="panel-card" aria-labelledby="d-cert">
        <header class="panel-card__header">
            <div>
                <h2 id="d-cert">{{ $certificate->type_label }}</h2>
                <p class="sub">Certificate #{{ $certificate->id }}</p>
            </div>
            <span class="status-pill status-pill--{{ $certificate->status }}">{{ $certificate->status_label }}</span>
        </header>
        <dl class="detail-grid">
            <div><dt>Type</dt><dd>
                <span class="cert-type-pill cert-type-pill--{{ $certificate->certificate_type }}">{{ $certificate->type_label }}</span>
            </dd></div>
            <div><dt>Request source</dt><dd>
                @if ($certificate->request_source)
                    <span class="cert-source-pill cert-source-pill--{{ $certificate->request_source }}">{{ $certificate->source_label }}</span>
                @else
                    <span class="text-secondary">—</span>
                @endif
            </dd></div>
            <div class="detail-grid__full"><dt>Purpose</dt><dd>{{ $certificate->purpose ?: '—' }}</dd></div>
            <div><dt>Event / activity date</dt><dd>{{ optional($certificate->related_event_date)?->format('M j, Y') ?? '—' }}</dd></div>
            <div><dt>Requested</dt><dd>{{ $certificate->created_at?->format('M j, Y g:i A') }}</dd></div>
            <div><dt>Requested by</dt><dd>{{ optional($certificate->requester)->name ?? '—' }}</dd></div>
            <div><dt>Approved by</dt><dd>{{ optional($certificate->approver)->name ?? '—' }}</dd></div>
            <div><dt>Approved at</dt><dd>{{ optional($certificate->approved_at)?->format('M j, Y g:i A') ?? '—' }}</dd></div>
            <div><dt>Released at</dt><dd>{{ optional($certificate->released_at)?->format('M j, Y g:i A') ?? '—' }}</dd></div>
            <div>
                <dt>Downloadable</dt>
                <dd>
                    @if ($certificate->is_downloadable)
                        <span class="dl-pill dl-pill--on">Yes</span>
                    @else
                        <span class="dl-pill dl-pill--off">No</span>
                    @endif
                </dd>
            </div>
            @unless ($clientView)
                <div><dt>Download enabled by</dt><dd>{{ $dlEnabler?->name ?? '—' }}</dd></div>
                <div><dt>Download enabled at</dt><dd>{{ optional($certificate->downloadable_at)?->format('M j, Y g:i A') ?? '—' }}</dd></div>
            @endunless
            <div class="detail-grid__full"><dt>Remarks</dt><dd>{{ $certificate->remarks ?: '—' }}</dd></div>
        </dl>
    </section>

    {{-- Client-facing download block. Button only renders when backend
         rules already pass; the controller is still the real gate. --}}
    @if ($clientView)
        <section class="panel-card panel-card--full cert-download-card" aria-labelledby="d-download">
            <header class="panel-card__header">
                <div>
                    <h2 id="d-download">Download availability</h2>
                    <p class="sub">Whether you can download your own copy of this certificate.</p>
                </div>
            </header>
            <div class="panel-card__body">
                @if ($canClientDownload && \Illuminate\Support\Facades\Route::has($clientDlRoute))
                    <p class="cert-download-card__msg cert-download-card__msg--ok">
                        This certificate has been released and authorized for download.
                    </p>
                    <a href="{{ route($clientDlRoute, $certificate) }}"
                       class="btn btn-primary"
                       target="_blank" rel="noopener">
                        Download certificate
                    </a>
                @elseif ($isReleased)
                    <p class="cert-download-card__msg cert-download-card__msg--warn">
                        Download is restricted. Please contact the clinic administrator for an official copy.
                    </p>
                @else
                    <p class="cert-download-card__msg cert-download-card__msg--muted">
                        This certificate is still being processed. Downloads become available only after the clinic releases and authorizes it.
                    </p>
                @endif
            </div>
        </section>
    @endif

    {{-- Linked visit + vitals --}}
    <section class="panel-card" aria-labelledby="d-visit">
        <header class="panel-card__header">
            <div>
                <h2 id="d-visit">Linked visit &amp; vitals</h2>
                <p class="sub">{{ $visit ? 'From the clinic assessment on file.' : 'No linked visit — vitals below will be blank on the printable.' }}</p>
            </div>
            @if ($visit && ! $clientView)
                <a href="{{ route("{$area}.visits.show", $visit) }}" class="btn btn-outline btn-sm">Open visit</a>
            @endif
        </header>
        <dl class="detail-grid">
            <div><dt>Assessment date</dt><dd>{{ $visit ? optional($visit->visit_date)->format('M j, Y') : '—' }}</dd></div>
            <div><dt>Blood pressure</dt><dd>{{ $visit?->blood_pressure ?: '—' }}</dd></div>
            <div><dt>Pulse rate</dt><dd>{{ $visit?->pulse_rate ?: '—' }}</dd></div>
            <div><dt>Respiratory rate</dt><dd>{{ $visit?->respiratory_rate ?: '—' }}</dd></div>
            <div><dt>O₂ saturation</dt><dd>{{ $visit?->oxygen_saturation ?: '—' }}</dd></div>
            <div><dt>Temperature</dt><dd>{{ $visit?->temperature ?: '—' }}</dd></div>
            <div><dt>Height</dt><dd>{{ $visit?->height ?: '—' }}</dd></div>
            <div><dt>Weight</dt><dd>{{ $visit?->weight ?: '—' }}</dd></div>
        </dl>
    </section>

    {{-- Printable preview — only for Health Clearance type --}}
    @if ($isClearance)
        <section class="panel-card panel-card--full cert-preview" aria-labelledby="d-preview">
            <header class="panel-card__header">
                <div>
                    <h2 id="d-preview">Printable preview</h2>
                    <p class="sub">What the Health Clearance will look like on paper.</p>
                </div>
                <span class="cert-preview__watermark" aria-hidden="true">PSU QUEZON</span>
            </header>

            <article class="cert-preview__paper" aria-label="Health Clearance preview">
                <header class="cert-preview__head">
                    <p class="cert-preview__eyebrow">Palawan State University — Quezon Campus</p>
                    <h3 class="cert-preview__title">IT HEALTH CLEARANCE</h3>
                    <p class="cert-preview__meta">
                        Issued on
                        <strong>{{ $certificate->created_at?->format('F j, Y') }}</strong>
                    </p>
                </header>

                <div class="cert-preview__body">
                    <p>
                        This is to certify that
                        <strong>{{ $patient?->full_name ?: '—' }}</strong>,
                        {{ $patient?->age ?? '—' }} years old, {{ $patient ? ucfirst($patient->sex) : '—' }},
                        of program/year <strong>{{ $patient?->department_or_course ?: '—' }}</strong>,
                        has been assessed and examined at the PSU Quezon Campus Medical Clinic
                        for health assessment.
                    </p>

                    <dl class="cert-preview__vitals">
                        <div><dt>BP</dt><dd>{{ $visit?->blood_pressure ?: '—' }}</dd></div>
                        <div><dt>Pulse Rate</dt><dd>{{ $visit?->pulse_rate ?: '—' }}</dd></div>
                        <div><dt>Respiratory Rate</dt><dd>{{ $visit?->respiratory_rate ?: '—' }}</dd></div>
                        <div><dt>O₂ Saturation</dt><dd>{{ $visit?->oxygen_saturation ?: '—' }}</dd></div>
                        <div><dt>Temperature</dt><dd>{{ $visit?->temperature ?: '—' }}</dd></div>
                    </dl>

                    @if ($certificate->remarks)
                        <p class="cert-preview__notes"><strong>Notes:</strong> {{ $certificate->remarks }}</p>
                    @endif
                </div>

                <footer class="cert-preview__foot">
                    <div class="cert-preview__sig">
                        <span class="cert-preview__sig-line"></span>
                        <p class="cert-preview__sig-label">Cluster Nurse / Attending</p>
                    </div>
                </footer>
            </article>

            @include('certificates._disclaimer', ['variant' => 'print'])
        </section>
    @endif

    {{-- Printable preview — for Medical Certificate requests (incl. IT Referral for Medical Certificate) --}}
    @if ($isMedCert)
        <section class="panel-card panel-card--full cert-preview cert-preview--medcert" aria-labelledby="d-preview-mc">
            <header class="panel-card__header">
                <div>
                    <h2 id="d-preview-mc">Printable preview</h2>
                    <p class="sub">{{ $isMCReferral
                        ? 'Mirrors the IT Referral for Medical Certificate paper form.'
                        : 'Medical Certificate request — legally distinct from a Health Clearance.' }}</p>
                </div>
                <span class="cert-preview__watermark" aria-hidden="true">PSU QUEZON</span>
            </header>

            <article class="cert-preview__paper" aria-label="Medical Certificate preview">
                <header class="cert-preview__head">
                    <p class="cert-preview__eyebrow">Palawan State University — Quezon Campus</p>
                    <h3 class="cert-preview__title">
                        {{ $isMCReferral ? 'IT REFERRAL FOR MEDICAL CERTIFICATE' : 'MEDICAL CERTIFICATE REQUEST' }}
                    </h3>
                    <p class="cert-preview__meta">
                        Date:
                        <strong>{{ $certificate->created_at?->format('F j, Y') }}</strong>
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

                    <p class="cert-preview__statement">
                        Medical Certificate needed for
                        <strong class="cert-preview__fill">{{ $certificate->purpose ?: '_______________' }}</strong>
                        @if ($certificate->related_event_date)
                            that will be held on
                            <strong class="cert-preview__fill">{{ $certificate->related_event_date->format('F j, Y') }}</strong>.
                        @else
                            that will be held on <span class="cert-preview__fill cert-preview__fill--blank">_______________</span>.
                        @endif
                    </p>

                    <h4 class="cert-preview__section">Vital signs</h4>
                    <dl class="cert-preview__vitals">
                        <div><dt>BP</dt><dd>{{ $visit?->blood_pressure ?: '—' }}</dd></div>
                        <div><dt>O₂ Saturation</dt><dd>{{ $visit?->oxygen_saturation ?: '—' }}</dd></div>
                        <div><dt>Temperature</dt><dd>{{ $visit?->temperature ?: '—' }}</dd></div>
                        <div><dt>Height</dt><dd>{{ $visit?->height ?: '—' }}</dd></div>
                        <div><dt>Pulse Rate</dt><dd>{{ $visit?->pulse_rate ?: '—' }}</dd></div>
                        <div><dt>Respiration</dt><dd>{{ $visit?->respiratory_rate ?: '—' }}</dd></div>
                        <div><dt>Weight</dt><dd>{{ $visit?->weight ?: '—' }}</dd></div>
                    </dl>

                    @if ($certificate->remarks)
                        <p class="cert-preview__notes"><strong>Remarks:</strong> {{ $certificate->remarks }}</p>
                    @endif
                </div>

                <footer class="cert-preview__foot">
                    <div class="cert-preview__sig">
                        <span class="cert-preview__sig-line"></span>
                        <p class="cert-preview__sig-label">Cluster Nurse / Attending</p>
                    </div>
                </footer>
            </article>
        </section>
    @endif
</div>
