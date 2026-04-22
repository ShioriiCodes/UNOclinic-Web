@php
    /**
     * Shared visits index page body.
     * Expects: $area, $visits, $filters, $counts, $staffChoices
     */
@endphp

<div class="page-header">
    <div>
        <h1>Clinic Visits</h1>
        <p class="sub">Record, review, and manage patient encounters at the clinic.</p>
    </div>
    <div class="page-header__actions">
        <a href="{{ route("{$area}.visits.create") }}" class="btn btn-primary">+ Record visit</a>
    </div>
</div>

{{-- Count strip --}}
<div class="count-strip">
    <div class="count-strip__item">
        <span class="count-strip__label">Total visits</span>
        <span class="count-strip__value">{{ $counts['total'] ?? 0 }}</span>
    </div>
    <div class="count-strip__item">
        <span class="status-pill status-pill--completed">Today</span>
        <span class="count-strip__value">{{ $counts['today'] ?? 0 }}</span>
    </div>
    <div class="count-strip__item">
        <span class="status-pill status-pill--pending">Pending</span>
        <span class="count-strip__value">{{ $counts['pending'] ?? 0 }}</span>
    </div>
    <div class="count-strip__item">
        <span class="status-pill status-pill--completed">Completed</span>
        <span class="count-strip__value">{{ $counts['completed'] ?? 0 }}</span>
    </div>
</div>

@include('visits._filters', [
    'area'           => $area,
    'filters'        => $filters,
    'staffChoices'   => $staffChoices   ?? collect(),
    'patientChoices' => $patientChoices ?? collect(),
])

@include('visits._table', [
    'area'   => $area,
    'visits' => $visits,
])
