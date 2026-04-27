@php
    /**
     * Shared filter bar for the patient index page.
     * Expects:
     *   $area     - 'admin' | 'staff'
     *   $filters  - assoc array: q, type, sex
     */
    $filters = $filters ?? [];
    $q    = $filters['q']    ?? '';
    $type = $filters['type'] ?? '';
    $sex  = $filters['sex']  ?? '';
    $hasFilters = $q !== '' || $type !== '' || $sex !== '';
@endphp

<form class="filter-bar"
      method="GET"
      action="{{ route("{$area}.patients.index") }}"
      role="search"
      aria-label="Filter patients">

    <div class="filter-bar__search">
        <label for="patient-search" class="sr-only">Search patients</label>
        <svg class="filter-bar__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
            <circle cx="11" cy="11" r="7"></circle>
            <path d="m20 20-3.5-3.5"></path>
        </svg>
        <input type="search"
               id="patient-search"
               name="q"
               value="{{ $q }}"
               class="form-control"
               placeholder="Search by name, ID, or department"
               autocomplete="off">
    </div>

    <div class="filter-bar__select">
        <label for="filter-type" class="sr-only">Filter by patient type</label>
        <select id="filter-type" name="type" class="form-control" aria-label="Patient type">
            <option value="">All types</option>
            <option value="student"   @selected($type === 'student')>Student</option>
            <option value="faculty"   @selected($type === 'faculty')>Faculty</option>
            <option value="personnel" @selected($type === 'personnel')>Personnel</option>
        </select>
    </div>

    <div class="filter-bar__select">
        <label for="filter-sex" class="sr-only">Filter by sex</label>
        <select id="filter-sex" name="sex" class="form-control" aria-label="Sex">
            <option value="">All sexes</option>
            <option value="male"   @selected($sex === 'male')>Male</option>
            <option value="female" @selected($sex === 'female')>Female</option>
        </select>
    </div>

    <div class="filter-bar__actions">
        <button type="submit" class="btn btn-primary">Apply</button>
        @if ($hasFilters)
            <a href="{{ route("{$area}.patients.index") }}" class="btn btn-outline" aria-label="Clear filters">Clear</a>
        @endif
    </div>
</form>
