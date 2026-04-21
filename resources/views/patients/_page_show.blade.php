@php
    /** Shared show page body. Expects: $area, $patient, $canDelete */
    $canDelete = $canDelete ?? false;
    $visitsCreateRoute = "{$area}.visits.create";
@endphp

<div class="page-header">
    <div>
        <a href="{{ route("{$area}.patients.index") }}" class="page-header__back">&larr; Patient records</a>
        <h1 class="sr-only">{{ $patient->full_name }}</h1>
    </div>
    <div class="page-header__actions">
        @if (\Illuminate\Support\Facades\Route::has($visitsCreateRoute))
            <a href="{{ route($visitsCreateRoute) }}" class="btn btn-accent">+ Record visit</a>
        @endif
        <a href="{{ route("{$area}.patients.edit", $patient) }}" class="btn btn-primary">Edit patient</a>
    </div>
</div>

@include('patients._profile', [
    'patient'  => $patient,
    'readOnly' => false,
])

@if ($canDelete)
    <section class="danger-zone" aria-labelledby="danger-zone">
        <div>
            <h3 id="danger-zone">Delete this patient record</h3>
            <p>Removes the record and unlinks any client account tied to it. Visits and certificates are not automatically cleaned up.</p>
        </div>
        <form method="POST"
              action="{{ route("{$area}.patients.destroy", $patient) }}"
              onsubmit="return confirm('Delete {{ $patient->full_name }}? This cannot be undone.');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger" aria-label="Delete {{ $patient->full_name }}">Delete record</button>
        </form>
    </section>
@endif
