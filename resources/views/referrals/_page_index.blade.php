@php
    /** Shared referrals index page body. Expects: $area, $referrals, $filters, $counts */
@endphp

<div class="page-header">
    <div>
        <h1>Referrals</h1>
        <p class="sub">Track patients referred for further medical management and their follow-ups.</p>
    </div>
    <div class="page-header__actions">
        <a href="{{ route("{$area}.referrals.create") }}" class="btn btn-primary">+ New referral</a>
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
        <span class="status-pill status-pill--scheduled">Scheduled</span>
        <span class="count-strip__value">{{ $counts['scheduled'] ?? 0 }}</span>
    </div>
    <div class="count-strip__item">
        <span class="status-pill status-pill--for_followup">For follow-up</span>
        <span class="count-strip__value">{{ $counts['for_followup'] ?? 0 }}</span>
    </div>
    <div class="count-strip__item">
        <span class="status-pill status-pill--completed">Completed</span>
        <span class="count-strip__value">{{ $counts['completed'] ?? 0 }}</span>
    </div>
</div>

@include('referrals._filters', [
    'area'           => $area,
    'filters'        => $filters,
    'patientChoices' => $patientChoices ?? collect(),
])

@include('referrals._table', [
    'area'      => $area,
    'referrals' => $referrals,
])
