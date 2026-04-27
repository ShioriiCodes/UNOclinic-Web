@php /** Shared create page body. Expects: $area, $referral, $patients, $visitsByPatient */ @endphp

<div class="page-header">
    <div>
        <h1>New referral</h1>
        <p class="sub">Refer a patient for further medical management at an outside facility.</p>
    </div>
    <div class="page-header__actions">
        <a href="{{ route("{$area}.referrals.index") }}" class="btn btn-outline">&larr; Back to list</a>
    </div>
</div>

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        Please fix the highlighted fields before saving.
    </div>
@endif

@include('referrals._form', [
    'area'            => $area,
    'referral'        => $referral,
    'mode'            => 'create',
    'patients'        => $patients,
    'visitsByPatient' => $visitsByPatient,
])
