@php /** Shared edit page body. Expects: $area, $referral, $patients, $visitsByPatient */ @endphp

<div class="page-header">
    <div>
        <a href="{{ route("{$area}.referrals.show", $referral) }}" class="page-header__back">&larr; Back to referral</a>
        <h1>Edit referral #{{ $referral->id }}</h1>
        <p class="sub">Status: {{ $referral->status_label }}</p>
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
    'mode'            => 'edit',
    'patients'        => $patients,
    'visitsByPatient' => $visitsByPatient,
])
