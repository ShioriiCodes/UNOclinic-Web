@php
    /**
     * Shared patient index page body.
     * Expects:
     *   $area       - 'admin' | 'staff'
     *   $patients   - paginator
     *   $filters    - assoc array
     *   $counts     - ['total','student','faculty','personnel']
     *   $canDelete  - bool (admin)
     *   $canCreate  - bool (admin + staff; false if you need to hide)
     */
    $canDelete = $canDelete ?? false;
    $canCreate = $canCreate ?? true;
@endphp

<div class="page-header">
    <div>
        <h1>Patient Records</h1>
        <p class="sub">Manage the clinic's patient database — students, faculty, and personnel.</p>
    </div>
    @if ($canCreate)
        <div class="page-header__actions">
            <a href="{{ route("{$area}.patients.create") }}" class="btn btn-primary">+ Add patient</a>
        </div>
    @endif
</div>

{{-- Count strip --}}
<div class="count-strip">
    <div class="count-strip__item">
        <span class="count-strip__label">Total</span>
        <span class="count-strip__value">{{ $counts['total'] ?? 0 }}</span>
    </div>
    <div class="count-strip__item">
        <span class="type-pill type-pill--student">Students</span>
        <span class="count-strip__value">{{ $counts['student'] ?? 0 }}</span>
    </div>
    <div class="count-strip__item">
        <span class="type-pill type-pill--faculty">Faculty</span>
        <span class="count-strip__value">{{ $counts['faculty'] ?? 0 }}</span>
    </div>
    <div class="count-strip__item">
        <span class="type-pill type-pill--personnel">Personnel</span>
        <span class="count-strip__value">{{ $counts['personnel'] ?? 0 }}</span>
    </div>
</div>

@include('patients._filters', ['area' => $area, 'filters' => $filters])

@include('patients._table', [
    'area'      => $area,
    'patients'  => $patients,
    'canDelete' => $canDelete,
])
