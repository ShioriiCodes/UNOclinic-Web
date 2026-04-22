@php
    /**
     * Shared details view for a single Referral.
     * Reused by admin/staff show pages and the client self-view.
     *
     * Expects:
     *   $referral   - Referral (loaded with patient, visit, creator)
     *   $clientView - bool (default false)
     *   $area       - 'admin'|'staff'|'client'
     */
    $clientView = $clientView ?? false;
    $area       = $area       ?? 'admin';
    $patient    = $referral->patient;
    $visit      = $referral->visit;
@endphp

<div class="profile-grid">

    {{-- Patient summary --}}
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

    {{-- Referral meta --}}
    <section class="panel-card" aria-labelledby="d-referral">
        <header class="panel-card__header">
            <div>
                <h2 id="d-referral">Referral</h2>
                <p class="sub">Referral #{{ $referral->id }}</p>
            </div>
            <span class="status-pill status-pill--{{ $referral->status }}">{{ $referral->status_label }}</span>
        </header>
        <dl class="detail-grid">
            <div><dt>Referral date</dt><dd>{{ optional($referral->referral_date)->format('M j, Y') }}</dd></div>
            <div><dt>Follow-up date</dt><dd>{{ optional($referral->follow_up_date)?->format('M j, Y') ?? '—' }}</dd></div>
            <div class="detail-grid__full"><dt>Referred to</dt><dd>{{ $referral->referred_to }}</dd></div>
            <div class="detail-grid__full"><dt>Reason for referral</dt><dd>{{ $referral->reason ?: '—' }}</dd></div>
            <div><dt>Created by</dt><dd>{{ optional($referral->creator)->name ?? '—' }}</dd></div>
            <div><dt>Created</dt><dd>{{ $referral->created_at?->format('M j, Y g:i A') }}</dd></div>
            <div class="detail-grid__full"><dt>Notes</dt><dd>{{ $referral->notes ?: '—' }}</dd></div>
        </dl>
    </section>

    {{-- Linked visit: vitals + consultation --}}
    <section class="panel-card" aria-labelledby="d-visit">
        <header class="panel-card__header">
            <div>
                <h2 id="d-visit">Linked visit</h2>
                <p class="sub">{{ $visit ? 'Consultation data used for this referral.' : 'No linked visit on record.' }}</p>
            </div>
            @if ($visit && ! $clientView)
                <a href="{{ route("{$area}.visits.show", $visit) }}" class="btn btn-outline btn-sm">Open visit</a>
            @endif
        </header>
        <dl class="detail-grid">
            <div><dt>Visit date</dt><dd>{{ $visit ? optional($visit->visit_date)->format('M j, Y') : '—' }}</dd></div>
            <div><dt>Blood pressure</dt><dd>{{ $visit?->blood_pressure ?: '—' }}</dd></div>
            <div><dt>Height</dt><dd>{{ $visit?->height ?: '—' }}</dd></div>
            <div><dt>Temperature</dt><dd>{{ $visit?->temperature ?: '—' }}</dd></div>
            <div><dt>Weight</dt><dd>{{ $visit?->weight ?: '—' }}</dd></div>
            <div><dt>Pulse rate</dt><dd>{{ $visit?->pulse_rate ?: '—' }}</dd></div>
            <div><dt>O₂ saturation</dt><dd>{{ $visit?->oxygen_saturation ?: '—' }}</dd></div>
            <div><dt>Respiratory rate</dt><dd>{{ $visit?->respiratory_rate ?: '—' }}</dd></div>
            <div class="detail-grid__full"><dt>Chief complaint</dt><dd>{{ $visit?->chief_complaint ?: '—' }}</dd></div>
            <div class="detail-grid__full"><dt>Action taken</dt><dd>{{ $visit?->action_taken ?: '—' }}</dd></div>
            <div class="detail-grid__full"><dt>Medications given</dt><dd>{{ $visit?->medications_given ?: '—' }}</dd></div>
        </dl>
    </section>

    {{-- Printable preview --}}
    <section class="panel-card panel-card--full cert-preview" aria-labelledby="d-preview">
        <header class="panel-card__header">
            <div>
                <h2 id="d-preview">Printable preview</h2>
                <p class="sub">What the referral will look like on paper.</p>
            </div>
            <span class="cert-preview__watermark" aria-hidden="true">PSU QUEZON</span>
        </header>

        <article class="cert-preview__paper" aria-label="Referral preview">
            <header class="cert-preview__head">
                <p class="cert-preview__eyebrow">Palawan State University — Quezon Campus</p>
                <h3 class="cert-preview__title">IT REFERRAL FOR FURTHER MEDICAL MANAGEMENT</h3>
                <p class="cert-preview__meta">
                    Date:
                    <strong>{{ optional($referral->referral_date)->format('F j, Y') ?? '—' }}</strong>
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
                    <div><dt>BP</dt><dd>{{ $visit?->blood_pressure ?: '—' }}</dd></div>
                    <div><dt>Height</dt><dd>{{ $visit?->height ?: '—' }}</dd></div>
                    <div><dt>Temperature</dt><dd>{{ $visit?->temperature ?: '—' }}</dd></div>
                    <div><dt>Weight</dt><dd>{{ $visit?->weight ?: '—' }}</dd></div>
                    <div><dt>Pulse Rate</dt><dd>{{ $visit?->pulse_rate ?: '—' }}</dd></div>
                    <div><dt>O₂ Saturation</dt><dd>{{ $visit?->oxygen_saturation ?: '—' }}</dd></div>
                    <div><dt>Respiratory Rate</dt><dd>{{ $visit?->respiratory_rate ?: '—' }}</dd></div>
                </dl>

                <h4 class="cert-preview__section">Consultation</h4>
                <p><strong>Chief complaint:</strong> {{ $visit?->chief_complaint ?: '—' }}</p>
                <p><strong>Action taken:</strong> {{ $visit?->action_taken ?: '—' }}</p>
                <p><strong>Medications given:</strong> {{ $visit?->medications_given ?: '—' }}</p>

                <h4 class="cert-preview__section">Referral</h4>
                <p><strong>Referred to:</strong> {{ $referral->referred_to }}</p>
                <p><strong>Reason:</strong> {{ $referral->reason }}</p>
                @if ($referral->follow_up_date)
                    <p><strong>Follow-up date:</strong> {{ $referral->follow_up_date->format('F j, Y') }}</p>
                @endif
                @if ($referral->notes)
                    <p class="cert-preview__notes"><strong>Notes:</strong> {{ $referral->notes }}</p>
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
</div>
