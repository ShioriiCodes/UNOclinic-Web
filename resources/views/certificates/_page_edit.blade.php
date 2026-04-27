@php /** Shared edit page body. Expects: $area, $certificate, $patients, $visitsByPatient */ @endphp

<div class="page-header">
    <div>
        <a href="{{ route("{$area}.certificates.show", $certificate) }}" class="page-header__back">&larr; Back to certificate</a>
        <h1>Edit certificate #{{ $certificate->id }}</h1>
        <p class="sub">{{ $certificate->type_label }} — status: {{ $certificate->status_label }}.</p>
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
    'mode'            => 'edit',
    'patients'        => $patients,
    'visitsByPatient' => $visitsByPatient,
])
