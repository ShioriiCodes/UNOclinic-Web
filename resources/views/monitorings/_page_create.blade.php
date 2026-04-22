@php
    /** Expects: $area, $patient, $monitoring */
@endphp

<div class="page-header">
    <div>
        <a href="{{ route("{$area}.patients.show", $patient) }}#monitoring" class="page-header__back">&larr; {{ $patient->full_name }}</a>
        <h1 class="sr-only">New monitoring entry</h1>
    </div>
</div>

<header class="page-title-block">
    <h1>New health monitoring entry</h1>
    <p>Periodic vitals snapshot for <strong>{{ $patient->full_name }}</strong>.</p>
</header>

@include('monitorings._form', ['mode' => 'create'])
