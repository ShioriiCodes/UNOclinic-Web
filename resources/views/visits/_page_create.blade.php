@php /** Shared create page body. Expects: $area, $visit, $patients, $staffChoices */ @endphp

<div class="page-header">
    <div>
        <h1>Record clinic visit</h1>
        <p class="sub">Log a new patient encounter with vitals, assessment, and outcome.</p>
    </div>
    <div class="page-header__actions">
        <a href="{{ route("{$area}.visits.index") }}" class="btn btn-outline">&larr; Back to list</a>
    </div>
</div>

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        Please fix the highlighted fields before saving.
    </div>
@endif

@include('visits._form', [
    'area'         => $area,
    'visit'        => $visit,
    'mode'         => 'create',
    'patients'     => $patients,
    'staffChoices' => $staffChoices,
])
