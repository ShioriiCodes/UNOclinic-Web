@php /** Shared create page body. Expects: $area, $certificate, $patients, $visitsByPatient */ @endphp

<div class="page-header">
    <div>
        <h1>New health certificate</h1>
        <p class="sub">Create a Health Clearance or other certificate for a patient on file.</p>
    </div>
    <div class="page-header__actions">
        <a href="{{ route("{$area}.certificates.index") }}" class="btn btn-outline">&larr; Back to list</a>
    </div>
</div>

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        Please fix the highlighted fields before saving.
    </div>
@endif

@include('certificates._form', [
    'area'            => $area,
    'certificate'     => $certificate,
    'mode'            => 'create',
    'patients'        => $patients,
    'visitsByPatient' => $visitsByPatient,
])
