@php
    /**
     * Shared disclaimer callout shown on any Health Clearance view or
     * printable. Pulled from the actual PSU IT Health Clearance form.
     *
     * Props:
     *   $variant - 'callout' (default) | 'print'
     */
    $variant = $variant ?? 'callout';
@endphp

<aside class="cert-disclaimer cert-disclaimer--{{ $variant }}" role="note" aria-label="Health Clearance disclaimer">
    <strong class="cert-disclaimer__title">Notice</strong>
    <p class="cert-disclaimer__body">
        This certifies that the client named above has been assessed and examined at the
        <strong>PSU Quezon Campus Medical Clinic</strong> for health assessment.
    </p>
    <p class="cert-disclaimer__body cert-disclaimer__body--emphasis">
        This <strong>DOES NOT</strong> serve as a Medical Certificate.
    </p>
</aside>
