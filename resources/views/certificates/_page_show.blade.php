@php
    use App\Models\HealthCertificate;

    /** Shared show page body (admin/staff). Expects: $area, $certificate */
    $isAdmin       = $area === 'admin';
    $canApprove    = $isAdmin && $certificate->status === HealthCertificate::STATUS_PENDING;
    $canRelease    = $isAdmin && $certificate->status === HealthCertificate::STATUS_APPROVED;
    $canReject     = $isAdmin && $certificate->status === HealthCertificate::STATUS_PENDING;
    $isReleased    = $certificate->status === HealthCertificate::STATUS_RELEASED;
    $canEnableDl   = $isAdmin && $isReleased && ! $certificate->is_downloadable;
    $canDisableDl  = $isAdmin && $isReleased &&   $certificate->is_downloadable;
    $isReferralForMedicalCertificate = $certificate->certificate_type === HealthCertificate::TYPE_MEDICAL_CERTIFICATE
        && in_array((string) $certificate->request_source, [
            HealthCertificate::SOURCE_REFERRAL_FOR_MEDICAL_CERTIFICATE,
            'referral_form',
        ], true);
@endphp

<div class="page-header">
    <div>
        <a href="{{ route("{$area}.certificates.index") }}" class="page-header__back">&larr; Health certificates</a>
        <h1>Certificate #{{ $certificate->id }}</h1>
        <p class="sub">{{ $certificate->type_label }} — status: <strong>{{ $certificate->status_label }}</strong>.</p>
    </div>
    <div class="page-header__actions">
        @if ($certificate->isHealthClearance() && \Illuminate\Support\Facades\Route::has("{$area}.certificates.print-health-clearance"))
            <a href="{{ route("{$area}.certificates.print-health-clearance", $certificate) }}"
               class="btn btn-outline"
               target="_blank"
               rel="noopener">
                Print Health Clearance
            </a>
        @endif
        @if ($isReferralForMedicalCertificate && \Illuminate\Support\Facades\Route::has("{$area}.certificates.print-referral-medical-certificate"))
            <a href="{{ route("{$area}.certificates.print-referral-medical-certificate", $certificate) }}"
               class="btn btn-outline"
               target="_blank"
               rel="noopener">
                Print Referral for Medical Certificate
            </a>
        @endif

        @if ($canReject)
            <form method="POST" action="{{ route("{$area}.certificates.reject", $certificate) }}" class="inline-form"
                  data-confirm-title="Reject certificate?"
                  data-confirm-message="The request will be marked as rejected."
                  data-confirm-confirm-label="Reject">
                @csrf
                <button type="submit" class="btn btn-danger">Reject</button>
            </form>
        @endif

        @if ($canApprove)
            <form method="POST" action="{{ route("{$area}.certificates.approve", $certificate) }}" class="inline-form"
                  data-confirm-title="Approve certificate?"
                  data-confirm-message="Marks the certificate as approved and records you as approver."
                  data-confirm-confirm-label="Approve">
                @csrf
                <button type="submit" class="btn btn-accent">Approve</button>
            </form>
        @endif

        @if ($canRelease)
            {{-- View-only release: client will see the record but cannot download. --}}
            <form method="POST" action="{{ route("{$area}.certificates.release", $certificate) }}" class="inline-form"
                  data-confirm-title="Release (view only)?"
                  data-confirm-message="The client will see the record but will NOT be able to download it."
                  data-confirm-confirm-label="Release">
                @csrf
                <button type="submit" class="btn btn-outline">Release (view only)</button>
            </form>

            {{-- Release + enable client download in a single admin action. --}}
            <form method="POST" action="{{ route("{$area}.certificates.release", $certificate) }}" class="inline-form"
                  data-confirm-title="Release &amp; allow download?"
                  data-confirm-message="The certificate will be released AND the client will be allowed to download it."
                  data-confirm-confirm-label="Release &amp; allow">
                @csrf
                <input type="hidden" name="allow_download" value="1">
                <button type="submit" class="btn btn-primary">Release &amp; allow download</button>
            </form>
        @endif

        @if ($canEnableDl)
            <form method="POST" action="{{ route("{$area}.certificates.enable-download", $certificate) }}" class="inline-form"
                  data-confirm-title="Allow client download?"
                  data-confirm-message="The client will be able to download this certificate."
                  data-confirm-confirm-label="Allow download">
                @csrf
                <button type="submit" class="btn btn-primary">Allow client download</button>
            </form>
        @endif

        @if ($canDisableDl)
            <form method="POST" action="{{ route("{$area}.certificates.disable-download", $certificate) }}" class="inline-form"
                  data-confirm-title="Disable client download?"
                  data-confirm-message="The client will no longer be able to download this certificate. The record stays released."
                  data-confirm-confirm-label="Disable download">
                @csrf
                <button type="submit" class="btn btn-danger">Disable download</button>
            </form>
        @endif

        @if ($isReleased && \Illuminate\Support\Facades\Route::has("{$area}.certificates.download") && $isAdmin)
            <a href="{{ route("{$area}.certificates.download", $certificate) }}" class="btn btn-outline" target="_blank" rel="noopener">Download (admin)</a>
        @endif

        <a href="{{ route("{$area}.certificates.edit", $certificate) }}" class="btn btn-outline">Edit</a>
    </div>
</div>

@include('certificates._details', [
    'certificate' => $certificate,
    'clientView'  => false,
    'area'        => $area,
])
