@php
    use App\Models\Setting;
    /**
     * Shared disclaimer callout shown on any Health Clearance view or
     * printable. Pulled from the actual PSU IT Health Clearance form.
     *
     * Props:
     *   $variant - 'callout' (default) | 'print'
     */
    $variant = $variant ?? 'callout';
    $customText = trim((string) Setting::getValue('health_clearance_disclaimer', ''));
    if ($customText === '') {
        $customText = 'This is not a valid Medical Certificate and is only valid with the authorized signature.';
    }
@endphp

<aside class="cert-disclaimer cert-disclaimer--{{ $variant }}" role="note" aria-label="Health Clearance disclaimer">
    <strong class="cert-disclaimer__title">Notice</strong>
    <p class="cert-disclaimer__body">
        This certifies that the client named above has been assessed and examined at the
        <strong>PSU Quezon Campus Medical Clinic</strong> for health assessment.
    </p>
    <p class="cert-disclaimer__body cert-disclaimer__body--emphasis">
        {{ $customText }}
    </p>
</aside>
