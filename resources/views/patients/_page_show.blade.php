@php
    /** Shared show page body.
     *  Expects: $area, $patient, $canDelete, $recentVisits, $recentReferrals,
     *           $recentMonitorings, $recentCertificates, $medicalConditions
     */
    $canDelete          = $canDelete ?? false;
    $recentVisits       = $recentVisits       ?? collect();
    $recentReferrals    = $recentReferrals    ?? collect();
    $recentMonitorings  = $recentMonitorings  ?? collect();
    $recentCertificates = $recentCertificates ?? collect();
    $medicalConditions  = $medicalConditions  ?? collect();
    $visitsCreateRoute = "{$area}.visits.create";
    $visitsIndexRoute  = "{$area}.visits.index";
    $visitsShowRoute   = "{$area}.visits.show";
    $visitsPrintRoute  = "{$area}.visits.print-client-form";
    $patientPrintRoute = "{$area}.patients.print-student-health-record";
    $referralsCreateRoute    = "{$area}.referrals.create";
    $referralsIndexRoute     = "{$area}.referrals.index";
    $referralsShowRoute      = "{$area}.referrals.show";
    $certificatesCreateRoute = "{$area}.certificates.create";
    $certificatesIndexRoute  = "{$area}.certificates.index";
    $certificatesShowRoute   = "{$area}.certificates.show";

    $sectionNav = [
        ['id' => 'profile',          'label' => 'Profile'],
        ['id' => 'parents',          'label' => 'Parents'],
        ['id' => 'guardians',        'label' => 'Guardians'],
        ['id' => 'history',          'label' => 'Medical history'],
        ['id' => 'allergies',        'label' => 'Allergies'],
        ['id' => 'medications',      'label' => 'Medications'],
        ['id' => 'hospitalizations', 'label' => 'Hospitalizations'],
        ['id' => 'consent',          'label' => 'Consent'],
        ['id' => 'monitoring',       'label' => 'Monitoring'],
        ['id' => 'visits',           'label' => 'Visits'],
        ['id' => 'referrals',        'label' => 'Referrals'],
        ['id' => 'certificates',     'label' => 'Certificates'],
    ];
@endphp

<div class="page-header">
    <div>
        <a href="{{ route("{$area}.patients.index") }}" class="page-header__back">&larr; Patient records</a>
        <h1 class="sr-only">{{ $patient->full_name }}</h1>
    </div>
    <div class="page-header__actions">
        @if (\Illuminate\Support\Facades\Route::has($patientPrintRoute))
            <a href="{{ route($patientPrintRoute, $patient) }}"
               class="btn btn-outline"
               target="_blank"
               rel="noopener">
                Print Student Health Record
            </a>
        @endif
        @if (\Illuminate\Support\Facades\Route::has($visitsCreateRoute))
            <a href="{{ route($visitsCreateRoute, ['patient_id' => $patient->id]) }}" class="btn btn-accent">+ Record visit</a>
        @endif
        <a href="{{ route("{$area}.patients.edit", $patient) }}" class="btn btn-primary">Edit patient</a>
    </div>
</div>

@include('patients._section_nav', ['sections' => $sectionNav])

<div id="profile">
    @include('patients._profile', [
        'patient'  => $patient,
        'readOnly' => false,
    ])
</div>

{{-- Student Health Record sub-sections (parents, guardians, history, allergies,
     medications, hospitalizations, consent, monitoring). --}}
@include('patients._sections', [
    'patient'           => $patient,
    'area'              => $area,
    'readOnly'          => false,
    'recentMonitorings' => $recentMonitorings,
    'medicalConditions' => $medicalConditions,
])

{{-- ==================== VISIT HISTORY ==================== --}}
<section id="visits" class="panel-card panel-card--full visit-history" aria-labelledby="p-visits" style="margin-top:1.25rem;">
    <header class="panel-card__header visit-history__head">
        <div>
            <h2 id="p-visits">Visit history</h2>
            <p class="sub">Most recent consultations for this patient.</p>
        </div>
        <div class="visit-history__actions">
            @if (\Illuminate\Support\Facades\Route::has($visitsCreateRoute))
                <a href="{{ route($visitsCreateRoute, ['patient_id' => $patient->id]) }}" class="btn btn-accent btn-sm">+ New visit</a>
            @endif
            @if (\Illuminate\Support\Facades\Route::has($visitsIndexRoute))
                <a href="{{ route($visitsIndexRoute, ['patient_id' => $patient->id]) }}" class="btn btn-outline btn-sm">View all</a>
            @endif
        </div>
    </header>

    <div class="panel-card__body">
        @if ($recentVisits->isEmpty())
            <p class="text-secondary" style="margin:0;">No clinic visits yet for this patient.</p>
        @else
            <ul class="visit-history__list">
                @foreach ($recentVisits as $v)
                    <li class="visit-history__item">
                        <div class="visit-history__date">
                            <span class="visit-history__date-main">{{ optional($v->visit_date)->format('M j, Y') }}</span>
                            <span class="visit-history__date-sub">{{ $v->visit_time ? \Illuminate\Support\Carbon::parse($v->visit_time)->format('g:i A') : '' }}</span>
                        </div>
                        <div class="visit-history__body">
                            <span class="status-pill status-pill--{{ $v->status }}">{{ $v->status_label }}</span>
                            <p class="visit-history__complaint">{{ \Illuminate\Support\Str::limit($v->chief_complaint, 120) }}</p>
                            @if ($v->attendant)
                                <p class="visit-history__meta">Attended by {{ $v->attendant->name }}</p>
                            @endif
                        </div>
                        <div class="visit-history__action">
                            @if (\Illuminate\Support\Facades\Route::has($visitsShowRoute))
                                <a href="{{ route($visitsShowRoute, $v) }}" class="btn btn-outline btn-sm">Open</a>
                            @endif
                            @if (\Illuminate\Support\Facades\Route::has($visitsPrintRoute))
                                <a href="{{ route($visitsPrintRoute, $v) }}"
                                   class="btn btn-outline btn-sm"
                                   target="_blank"
                                   rel="noopener">
                                    Print
                                </a>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>

{{-- ==================== REFERRAL HISTORY ==================== --}}
<section id="referrals" class="panel-card panel-card--full visit-history" aria-labelledby="p-referrals" style="margin-top:1.25rem;">
    <header class="panel-card__header visit-history__head">
        <div>
            <h2 id="p-referrals">Referral history</h2>
            <p class="sub">Patients this record has been referred out for further medical management.</p>
        </div>
        <div class="visit-history__actions">
            @if (\Illuminate\Support\Facades\Route::has($referralsCreateRoute))
                <a href="{{ route($referralsCreateRoute, ['patient_id' => $patient->id]) }}" class="btn btn-accent btn-sm">+ New referral</a>
            @endif
            @if (\Illuminate\Support\Facades\Route::has($referralsIndexRoute))
                <a href="{{ route($referralsIndexRoute, ['patient_id' => $patient->id]) }}" class="btn btn-outline btn-sm">View all</a>
            @endif
        </div>
    </header>

    <div class="panel-card__body">
        @if ($recentReferrals->isEmpty())
            <p class="text-secondary" style="margin:0;">No referrals yet for this patient.</p>
        @else
            <ul class="visit-history__list">
                @foreach ($recentReferrals as $r)
                    <li class="visit-history__item">
                        <div class="visit-history__date">
                            <span class="visit-history__date-main">{{ optional($r->referral_date)->format('M j, Y') }}</span>
                            @if ($r->follow_up_date)
                                <span class="visit-history__date-sub">Follow-up: {{ $r->follow_up_date->format('M j, Y') }}</span>
                            @endif
                        </div>
                        <div class="visit-history__body">
                            <span class="status-pill status-pill--{{ $r->status }}">{{ $r->status_label }}</span>
                            <p class="visit-history__complaint"><strong>{{ $r->referred_to }}</strong> — {{ \Illuminate\Support\Str::limit($r->reason, 100) }}</p>
                            @if ($r->creator)
                                <p class="visit-history__meta">Created by {{ $r->creator->name }}</p>
                            @endif
                        </div>
                        <div class="visit-history__action">
                            @if (\Illuminate\Support\Facades\Route::has($referralsShowRoute))
                                <a href="{{ route($referralsShowRoute, $r) }}" class="btn btn-outline btn-sm">Open</a>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>

{{-- ==================== HEALTH CERTIFICATES ==================== --}}
<section id="certificates" class="panel-card panel-card--full visit-history" aria-labelledby="p-certs" style="margin-top:1.25rem;">
    <header class="panel-card__header visit-history__head">
        <div>
            <h2 id="p-certs">Health certificates</h2>
            <p class="sub">Health Clearance and Medical Certificate requests issued to this patient.</p>
        </div>
        <div class="visit-history__actions">
            @if (\Illuminate\Support\Facades\Route::has($certificatesCreateRoute))
                <a href="{{ route($certificatesCreateRoute, [
                    'patient_id' => $patient->id,
                    'type'       => \App\Models\HealthCertificate::TYPE_HEALTH_CLEARANCE,
                ]) }}" class="btn btn-accent btn-sm">+ Health Clearance</a>
                <a href="{{ route($certificatesCreateRoute, [
                    'patient_id' => $patient->id,
                    'type'       => \App\Models\HealthCertificate::TYPE_MEDICAL_CERTIFICATE,
                    'source'     => \App\Models\HealthCertificate::SOURCE_REFERRAL_FOR_MEDICAL_CERTIFICATE,
                ]) }}" class="btn btn-outline btn-sm">+ Medical Cert.</a>
            @endif
            @if (\Illuminate\Support\Facades\Route::has($certificatesIndexRoute))
                <a href="{{ route($certificatesIndexRoute, ['patient_id' => $patient->id]) }}" class="btn btn-outline btn-sm">View all</a>
            @endif
        </div>
    </header>

    <div class="panel-card__body">
        @if ($recentCertificates->isEmpty())
            <p class="text-secondary" style="margin:0;">No certificate records for this patient yet.</p>
        @else
            <ul class="visit-history__list">
                @foreach ($recentCertificates as $c)
                    <li class="visit-history__item">
                        <div class="visit-history__date">
                            <span class="visit-history__date-main">{{ $c->created_at?->format('M j, Y') }}</span>
                            @if ($c->related_event_date)
                                <span class="visit-history__date-sub">Event: {{ $c->related_event_date->format('M j, Y') }}</span>
                            @endif
                        </div>
                        <div class="visit-history__body">
                            <span class="cert-type-pill cert-type-pill--{{ $c->certificate_type }}">{{ $c->type_label }}</span>
                            <span class="status-pill status-pill--{{ $c->status }}">{{ $c->status_label }}</span>
                            @if ($c->purpose)
                                <p class="visit-history__complaint">{{ \Illuminate\Support\Str::limit($c->purpose, 120) }}</p>
                            @endif
                            @if ($c->approver)
                                <p class="visit-history__meta">Approved by {{ $c->approver->name }}</p>
                            @endif
                        </div>
                        <div class="visit-history__action">
                            @if (\Illuminate\Support\Facades\Route::has($certificatesShowRoute))
                                <a href="{{ route($certificatesShowRoute, $c) }}" class="btn btn-outline btn-sm">Open</a>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>

@if ($canDelete)
    <section class="danger-zone" aria-labelledby="danger-zone">
        <div>
            <h3 id="danger-zone">Delete this patient record</h3>
            <p>Removes the record and unlinks any client account tied to it. Visits and certificates are not automatically cleaned up.</p>
        </div>
        <form method="POST" action="{{ route("{$area}.patients.destroy", $patient) }}">
            @csrf
            @method('DELETE')
            <button type="submit"
                    class="btn btn-danger"
                    aria-label="Delete {{ $patient->full_name }}"
                    data-confirm="This will permanently remove {{ $patient->full_name }}'s patient record. Linked visits and certificates will remain but will lose their patient reference."
                    data-confirm-title="Delete patient record?"
                    data-confirm-ok="Delete record"
                    data-confirm-cancel="Keep record"
                    data-confirm-tone="danger"
                    data-confirm-icon="trash">
                Delete record
            </button>
        </form>
    </section>
@endif
