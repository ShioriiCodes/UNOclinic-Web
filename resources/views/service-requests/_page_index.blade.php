@php
    use App\Models\ServiceRequest;

    /**
     * Shared index page body for the service-requests inbox.
     * Expects: $area ('admin'|'staff'), $requests, $filters, $counts,
     *          $requesterChoices
     */
@endphp

<div class="page-header">
    <div>
        <h1>Service Requests</h1>
        <p class="sub">Review, process, and convert client-submitted service requests.</p>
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
        <span class="status-pill status-pill--under_review">Under review</span>
        <span class="count-strip__value">{{ $counts['under_review'] ?? 0 }}</span>
    </div>
    <div class="count-strip__item">
        <span class="status-pill status-pill--in_progress">In progress</span>
        <span class="count-strip__value">{{ $counts['in_progress'] ?? 0 }}</span>
    </div>
    <div class="count-strip__item">
        <span class="status-pill status-pill--completed">Completed</span>
        <span class="count-strip__value">{{ $counts['completed'] ?? 0 }}</span>
    </div>
</div>

@include('service-requests._filters', [
    'area'             => $area,
    'filters'          => $filters,
    'requesterChoices' => $requesterChoices ?? collect(),
])

@include('service-requests._table', [
    'area'     => $area,
    'requests' => $requests,
])
