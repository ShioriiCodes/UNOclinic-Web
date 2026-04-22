@php
    /** Expects: $area, $patient, $monitoring */
@endphp

<div class="page-header">
    <div>
        <a href="{{ route("{$area}.patients.show", $patient) }}#monitoring" class="page-header__back">&larr; {{ $patient->full_name }}</a>
        <h1 class="sr-only">Edit monitoring entry</h1>
    </div>
</div>

<header class="page-title-block">
    <h1>Edit monitoring entry</h1>
    <p>{{ $monitoring->monitoring_date?->format('F j, Y') ?? 'Entry' }} — {{ $patient->full_name }}</p>
</header>

@include('monitorings._form', ['mode' => 'edit'])
