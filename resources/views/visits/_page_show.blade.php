@php
    /** Shared show page body (admin/staff). Expects: $area, $visit */
    $referralsCreateRoute    = "{$area}.referrals.create";
    $certificatesCreateRoute = "{$area}.certificates.create";
@endphp

<div class="page-header">
    <div>
        <a href="{{ route("{$area}.visits.index") }}" class="page-header__back">&larr; Clinic visits</a>
        <h1 class="sr-only">Visit on {{ optional($visit->visit_date)->format('M j, Y') }}</h1>
    </div>
    <div class="page-header__actions">
        <a href="{{ route("{$area}.visits.index") }}" class="btn btn-outline">Back to list</a>

        @if (\Illuminate\Support\Facades\Route::has($referralsCreateRoute))
            <a href="{{ route($referralsCreateRoute, [
                'patient_id' => $visit->patient_id,
                'visit_id'   => $visit->id,
            ]) }}" class="btn btn-outline">Create referral</a>
        @endif
        @if (\Illuminate\Support\Facades\Route::has($certificatesCreateRoute))
            <a href="{{ route($certificatesCreateRoute, [
                'patient_id' => $visit->patient_id,
                'visit_id'   => $visit->id,
                'type'       => \App\Models\HealthCertificate::TYPE_HEALTH_CLEARANCE,
            ]) }}" class="btn btn-accent">Issue Health Clearance</a>
            <a href="{{ route($certificatesCreateRoute, [
                'patient_id' => $visit->patient_id,
                'visit_id'   => $visit->id,
                'type'       => \App\Models\HealthCertificate::TYPE_MEDICAL_CERTIFICATE,
                'source'     => \App\Models\HealthCertificate::SOURCE_REFERRAL_FOR_MEDICAL_CERTIFICATE,
            ]) }}" class="btn btn-outline">Request Medical Certificate</a>
        @endif

        {{-- Prints the IT Client Form preview rendered below (cert-preview--client). --}}
        <button type="button" class="btn btn-outline" onclick="window.print()" aria-label="Print IT Client Form">Print IT Client Form</button>

        <a href="{{ route("{$area}.visits.edit", $visit) }}" class="btn btn-primary">Edit visit</a>
    </div>
</div>

@include('visits._details', [
    'visit'      => $visit,
    'clientView' => false,
    'area'       => $area,
])
