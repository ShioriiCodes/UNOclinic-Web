@php /** Shared edit page body. Expects: $area, $patient, $linkableUsers */ @endphp

<div class="page-header">
    <div>
        <h1>Edit patient</h1>
        <p class="sub">Update the record for <strong>{{ $patient->full_name }}</strong>.</p>
    </div>
    <div class="page-header__actions">
        <a href="{{ route("{$area}.patients.show", $patient) }}" class="btn btn-outline">&larr; Back to profile</a>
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
    'mode'          => 'edit',
    'linkableUsers' => $linkableUsers,
])
