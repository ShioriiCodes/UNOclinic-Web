@php
    use App\Models\ServiceRequest;

    /**
     * Shared filter bar for the service-requests inbox.
     * Expects: $area, $filters, $requesterChoices
     */
    $filters          = $filters          ?? [];
    $requesterChoices = $requesterChoices ?? collect();

    $q       = $filters['q']       ?? '';
    $type    = $filters['type']    ?? '';
    $status  = $filters['status']  ?? '';
    $userId  = $filters['user_id'] ?? '';
    $date    = $filters['date']    ?? '';

    $hasFilters = $q !== '' || $type !== '' || $status !== '' || (string) $userId !== '' || $date !== '';
@endphp

<form class="filter-bar filter-bar--requests"
      method="GET"
      action="{{ route("{$area}.requests.index") }}"
      role="search"
      aria-label="Filter service requests">

    <div class="filter-bar__search">
        <label for="sr-search" class="sr-only">Search service requests</label>
        <svg class="filter-bar__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
            <circle cx="11" cy="11" r="7"></circle>
            <path d="m20 20-3.5-3.5"></path>
        </svg>
        <input type="search"
               id="sr-search"
               name="q"
               value="{{ $q }}"
               class="form-control"
               placeholder="Search requester, subject, message, or remarks"
               autocomplete="off">
    </div>

    <div class="filter-bar__select">
        <label for="filter-type" class="sr-only">Filter by type</label>
        <select id="filter-type" name="type" class="form-control" aria-label="Request type">
            <option value="">All types</option>
            @foreach (ServiceRequest::TYPES as $t)
                <option value="{{ $t }}" @selected($type === $t)>{{ ServiceRequest::TYPE_LABELS[$t] }}</option>
            @endforeach
        </select>
    </div>

    <div class="filter-bar__select">
        <label for="filter-status" class="sr-only">Filter by status</label>
        <select id="filter-status" name="status" class="form-control" aria-label="Request status">
            <option value="">All statuses</option>
            @foreach (ServiceRequest::STATUSES as $s)
                <option value="{{ $s }}" @selected($status === $s)>{{ ServiceRequest::STATUS_LABELS[$s] }}</option>
            @endforeach
        </select>
    </div>

    @if ($requesterChoices->isNotEmpty())
        <div class="filter-bar__select">
            <label for="filter-user" class="sr-only">Filter by requester</label>
            <select id="filter-user" name="user_id" class="form-control" aria-label="Requester">
                <option value="">Any requester</option>
                @foreach ($requesterChoices as $r)
                    <option value="{{ $r->id }}" @selected((string) $userId === (string) $r->id)>{{ $r->label }}</option>
                @endforeach
            </select>
        </div>
    @elseif (! empty($userId))
        <input type="hidden" name="user_id" value="{{ $userId }}">
    @endif

    <div class="filter-bar__select">
        <label for="filter-date" class="sr-only">Filter by submission date</label>
        <input type="date"
               id="filter-date"
               name="date"
               value="{{ $date }}"
               class="form-control"
               aria-label="Submission date"
               title="Date submitted">
    </div>

    <div class="filter-bar__actions">
        <button type="submit" class="btn btn-primary">Apply</button>
        @if ($hasFilters)
            <a href="{{ route("{$area}.requests.index") }}" class="btn btn-outline" aria-label="Clear filters">Clear</a>
        @endif
    </div>
</form>
