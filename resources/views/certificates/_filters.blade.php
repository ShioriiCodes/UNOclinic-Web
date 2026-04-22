@php
    use App\Models\HealthCertificate;

    /**
     * Shared filter bar for the certificates index page.
     * Expects:
     *   $area           - 'admin' | 'staff'
     *   $filters        - assoc: q, type, status, source, patient_id
     *   $patientChoices - Collection of {id,label} patients
     */
    $filters        = $filters ?? [];
    $patientChoices = $patientChoices ?? collect();
    $q       = $filters['q']          ?? '';
    $type    = $filters['type']       ?? '';
    $status  = $filters['status']     ?? '';
    $source  = $filters['source']     ?? '';
    $patient = $filters['patient_id'] ?? '';
    $hasFilters = $q !== '' || $type !== '' || $status !== '' || $source !== '' || $patient !== '';
@endphp

<form class="filter-bar"
      method="GET"
      action="{{ route("{$area}.certificates.index") }}"
      role="search"
      aria-label="Filter health certificates">

    <div class="filter-bar__search">
        <label for="cert-search" class="sr-only">Search certificates</label>
        <svg class="filter-bar__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
            <circle cx="11" cy="11" r="7"></circle>
            <path d="m20 20-3.5-3.5"></path>
        </svg>
        <input type="search"
               id="cert-search"
               name="q"
               value="{{ $q }}"
               class="form-control"
               placeholder="Search by patient or purpose"
               autocomplete="off">
    </div>

    <div class="filter-bar__select">
        <label for="filter-type" class="sr-only">Filter by certificate type</label>
        <select id="filter-type" name="type" class="form-control" aria-label="Certificate type">
            <option value="">All types</option>
            @foreach (HealthCertificate::TYPES as $t)
                <option value="{{ $t }}" @selected($type === $t)>{{ HealthCertificate::TYPE_LABELS[$t] ?? $t }}</option>
            @endforeach
        </select>
    </div>

    <div class="filter-bar__select">
        <label for="filter-status" class="sr-only">Filter by status</label>
        <select id="filter-status" name="status" class="form-control" aria-label="Certificate status">
            <option value="">All statuses</option>
            @foreach (HealthCertificate::STATUSES as $s)
                <option value="{{ $s }}" @selected($status === $s)>{{ ucfirst($s) }}</option>
            @endforeach
        </select>
    </div>

    <div class="filter-bar__select">
        <label for="filter-source" class="sr-only">Filter by request source</label>
        <select id="filter-source" name="source" class="form-control" aria-label="Request source">
            <option value="">All sources</option>
            @foreach (HealthCertificate::SOURCES as $src)
                <option value="{{ $src }}" @selected($source === $src)>{{ HealthCertificate::SOURCE_LABELS[$src] ?? $src }}</option>
            @endforeach
        </select>
    </div>

    @if ($patientChoices->isNotEmpty())
        <div class="filter-bar__select">
            <label for="filter-patient" class="sr-only">Filter by patient</label>
            <select id="filter-patient" name="patient_id" class="form-control" aria-label="Patient">
                <option value="">Any patient</option>
                @foreach ($patientChoices as $p)
                    <option value="{{ $p->id }}" @selected((string) $patient === (string) $p->id)>{{ $p->label }}</option>
                @endforeach
            </select>
        </div>
    @elseif (! empty($patient))
        {{-- Fallback: preserve pre-filtered patient_id even if we didn't receive the full choice list. --}}
        <input type="hidden" name="patient_id" value="{{ $patient }}">
    @endif

    <div class="filter-bar__actions">
        <button type="submit" class="btn btn-primary">Apply</button>
        @if ($hasFilters)
            <a href="{{ route("{$area}.certificates.index") }}" class="btn btn-outline" aria-label="Clear filters">Clear</a>
        @endif
    </div>
</form>
