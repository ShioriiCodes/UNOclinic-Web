@php
    use App\Models\Referral;

    /**
     * Shared filter bar for the referrals index page.
     * Expects: $area, $filters, $patientChoices
     */
    $filters       = $filters       ?? [];
    $patientChoices = $patientChoices ?? collect();

    $q              = $filters['q']              ?? '';
    $status         = $filters['status']         ?? '';
    $date           = $filters['date']           ?? '';
    $followUpDate   = $filters['follow_up_date'] ?? '';
    $patientId      = $filters['patient_id']     ?? '';
    $referredTo     = $filters['referred_to']    ?? '';

    $hasFilters = $q !== ''
        || $status !== ''
        || $date !== ''
        || $followUpDate !== ''
        || (string) $patientId !== ''
        || $referredTo !== '';
@endphp

<form class="filter-bar filter-bar--referrals"
      method="GET"
      action="{{ route("{$area}.referrals.index") }}"
      role="search"
      aria-label="Filter referrals">

    <div class="filter-bar__search">
        <label for="ref-search" class="sr-only">Search referrals</label>
        <svg class="filter-bar__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
            <circle cx="11" cy="11" r="7"></circle>
            <path d="m20 20-3.5-3.5"></path>
        </svg>
        <input type="search"
               id="ref-search"
               name="q"
               value="{{ $q }}"
               class="form-control"
               placeholder="Search by patient, reason, or referred-to"
               autocomplete="off">
    </div>

    <div class="filter-bar__select">
        <label for="filter-status" class="sr-only">Filter by status</label>
        <select id="filter-status" name="status" class="form-control" aria-label="Referral status">
            <option value="">All statuses</option>
            @foreach (Referral::STATUSES as $s)
                <option value="{{ $s }}" @selected($status === $s)>{{ Referral::STATUS_LABELS[$s] ?? ucfirst($s) }}</option>
            @endforeach
        </select>
    </div>

    @if ($patientChoices->isNotEmpty())
        <div class="filter-bar__select">
            <label for="filter-patient" class="sr-only">Filter by patient</label>
            <select id="filter-patient" name="patient_id" class="form-control" aria-label="Patient">
                <option value="">Any patient</option>
                @foreach ($patientChoices as $p)
                    <option value="{{ $p->id }}" @selected((string) $patientId === (string) $p->id)>{{ $p->label }}</option>
                @endforeach
            </select>
        </div>
    @elseif (! empty($patientId))
        <input type="hidden" name="patient_id" value="{{ $patientId }}">
    @endif

    <div class="filter-bar__select">
        <label for="filter-referred-to" class="sr-only">Filter by referred-to</label>
        <input type="text"
               id="filter-referred-to"
               name="referred_to"
               value="{{ $referredTo }}"
               class="form-control"
               placeholder="Referred to…"
               aria-label="Referred to">
    </div>

    <div class="filter-bar__select">
        <label for="filter-date" class="sr-only">Filter by referral date</label>
        <input type="date"
               id="filter-date"
               name="date"
               value="{{ $date }}"
               class="form-control"
               aria-label="Referral date"
               title="Referral date">
    </div>

    <div class="filter-bar__select">
        <label for="filter-follow-up" class="sr-only">Filter by follow-up date</label>
        <input type="date"
               id="filter-follow-up"
               name="follow_up_date"
               value="{{ $followUpDate }}"
               class="form-control"
               aria-label="Follow-up date"
               title="Follow-up date">
    </div>

    <div class="filter-bar__actions">
        <button type="submit" class="btn btn-primary">Apply</button>
        @if ($hasFilters)
            <a href="{{ route("{$area}.referrals.index") }}" class="btn btn-outline" aria-label="Clear filters">Clear</a>
        @endif
    </div>
</form>
