@php /** Shared edit page body. Expects: $area, $visit, $patients, $staffChoices */ @endphp

<div class="page-header">
    <div>
        <a href="{{ route("{$area}.visits.show", $visit) }}" class="page-header__back">&larr; Visit details</a>
        <h1>Edit clinic visit</h1>
        <p class="sub">Update the assessment, vitals, or status of this visit.</p>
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
    'mode'         => 'edit',
    'patients'     => $patients,
    'staffChoices' => $staffChoices,
])
