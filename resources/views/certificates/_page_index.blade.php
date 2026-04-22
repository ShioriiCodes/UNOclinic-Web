@php
    /**
     * Shared certificates index page body (admin/staff).
     * Expects: $area, $certificates, $filters, $counts
     */
@endphp

<div class="page-header">
    <div>
        <h1>Health Certificates</h1>
        <p class="sub">Issue, approve, and release Health Clearances and other certificate types.</p>
    </div>
    <div class="page-header__actions">
        <a href="{{ route("{$area}.certificates.create") }}" class="btn btn-primary">+ New certificate</a>
    </div>
</div>

<div class="count-strip">
    <div class="count-strip__item">
        <span class="count-strip__label">Total</span>
        <span class="count-strip__value">{{ $counts['total'] ?? 0 }}</span>
    </div>
    <div class="count-strip__item">
        <span class="status-pill status-pill--pending">Pending</span>
        <span class="count-strip__value">{{ $counts['pending'] ?? 0 }}</span>
    </div>
    <div class="count-strip__item">
        <span class="status-pill status-pill--approved">Approved</span>
        <span class="count-strip__value">{{ $counts['approved'] ?? 0 }}</span>
    </div>
    <div class="count-strip__item">
        <span class="status-pill status-pill--released">Released</span>
        <span class="count-strip__value">{{ $counts['released'] ?? 0 }}</span>
    </div>
    <div class="count-strip__item">
        <span class="cert-type-pill cert-type-pill--health_clearance">Clearances</span>
        <span class="count-strip__value">{{ $counts['clearances'] ?? 0 }}</span>
    </div>
</div>

@include('certificates._filters', [
    'area'           => $area,
    'filters'        => $filters,
    'patientChoices' => $patientChoices ?? collect(),
])

@include('certificates._table', [
    'area'         => $area,
    'certificates' => $certificates,
])
