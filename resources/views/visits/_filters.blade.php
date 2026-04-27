@php
    use App\Models\ClinicVisit;

    /**
     * Shared filter bar for the visits index page.
     * Expects:
     *   $area           - 'admin' | 'staff'
     *   $filters        - assoc array: q, status, date, patient_id, attended_by
     *   $staffChoices   - Collection of {id,name} users
     *   $patientChoices - Collection of {id,label,type} patients
     */
    $filters        = $filters ?? [];
    $staffChoices   = $staffChoices   ?? collect();
    $patientChoices = $patientChoices ?? collect();
    $q              = $filters['q']           ?? '';
    $status         = $filters['status']      ?? '';
    $date           = $filters['date']        ?? '';
    $patientId      = $filters['patient_id']  ?? '';
    $attendedBy     = $filters['attended_by'] ?? '';
    $hasFilters     = $q !== '' || $status !== '' || $date !== '' || $patientId !== '' || $attendedBy !== '';
@endphp

<form class="filter-bar"
      method="GET"
      action="{{ route("{$area}.visits.index") }}"
      role="search"
      aria-label="Filter clinic visits">

    <div class="filter-bar__search">
        <label for="visit-search" class="sr-only">Search visits</label>
        <svg class="filter-bar__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
            <circle cx="11" cy="11" r="7"></circle>
            <path d="m20 20-3.5-3.5"></path>
        </svg>
        <input type="search"
               id="visit-search"
               name="q"
               value="{{ $q }}"
               class="form-control"
               placeholder="Search by patient or complaint"
               autocomplete="off">
    </div>

    <div class="filter-bar__select">
        <label for="filter-status" class="sr-only">Filter by status</label>
        <select id="filter-status" name="status" class="form-control" aria-label="Visit status">
            <option value="">All statuses</option>
            @foreach (ClinicVisit::STATUSES as $s)
                <option value="{{ $s }}" @selected($status === $s)>{{ ucfirst($s) }}</option>
            @endforeach
        </select>
    </div>

    <div class="filter-bar__select">
        <label for="filter-date" class="sr-only">Filter by date</label>
        <input type="date"
               id="filter-date"
               name="date"
               value="{{ $date }}"
               class="form-control"
               aria-label="Visit date">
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
    @endif

    @if ($staffChoices->isNotEmpty())
        <div class="filter-bar__select">
            <label for="filter-attended" class="sr-only">Filter by attending staff</label>
            <select id="filter-attended" name="attended_by" class="form-control" aria-label="Attended by">
                <option value="">Any staff</option>
                @foreach ($staffChoices as $s)
                    <option value="{{ $s->id }}" @selected((string) $attendedBy === (string) $s->id)>{{ $s->name }}</option>
                @endforeach
            </select>
        </div>
    @endif

    <div class="filter-bar__actions">
        <button type="submit" class="btn btn-primary">Apply</button>
        @if ($hasFilters)
            <a href="{{ route("{$area}.visits.index") }}" class="btn btn-outline" aria-label="Clear filters">Clear</a>
        @endif
    </div>
</form>
