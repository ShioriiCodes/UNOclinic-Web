@php /** Shared create page body. Expects: $area, $patient, $linkableUsers */ @endphp

<div class="page-header">
    <div>
        <h1>Add patient</h1>
        <p class="sub">Create a new patient record.</p>
    </div>
    <div class="page-header__actions">
        <a href="{{ route("{$area}.patients.index") }}" class="btn btn-outline">&larr; Back to list</a>
    </div>
</div>

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        Please fix the highlighted fields before saving.
    </div>
@endif

@include('patients._form', [
    'area'          => $area,
    'patient'       => $patient,
    'mode'          => 'create',
    'linkableUsers' => $linkableUsers,
])
