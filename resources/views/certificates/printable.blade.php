@php
    use App\Models\HealthCertificate;
    use App\Models\Setting;
    /**
     * Print-ready standalone view used when no real certificate file
     * exists on disk yet. Rendered by CertificateFileStreamer as the
     * download fallback — the browser's native "Save as PDF" turns this
     * into a real artefact without requiring a PDF library.
     *
     * Expects: $certificate (with patient, visit, approver loaded)
     */
    $patient      = $certificate->patient;
    $visit        = $certificate->visit;
    $isClearance  = $certificate->isHealthClearance();
    $isMedCert    = $certificate->isMedicalCertificate();
    $isMCReferral = $certificate->isReferralForMedicalCertificate();
    $showDisclaimer = $showDisclaimer ?? true;
    $hcDisclaimer = trim((string) Setting::getValue('health_clearance_disclaimer', ''));
    if ($hcDisclaimer === '') {
        $hcDisclaimer = 'This is not a valid Medical Certificate and is only valid with the authorized signature.';
    }
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Certificate #{{ $certificate->id }} — {{ $certificate->type_label }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <style>
        /* Scope the print layout to this standalone document so we don't
           conflict with the app chrome we strip out here. */
        :root {
            --c-orange: #F97316;
            --c-blue:   #0F4C81;
        }
        html, body {
            background: #f3f4f6;
            margin: 0;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            color: #111827;
        }
        .doc-shell {
            width: 100%;
            max-width: 190mm;
            margin: 12px auto 24px;
            padding: 0;
        }
        .doc-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
            flex-wrap: wrap;
        }
        .doc-toolbar__title {
            font-size: 0.85rem;
            color: #6b7280;
            margin: 0;
        }
        .doc-toolbar__btn {
            display: inline-block;
            padding: 8px 14px;
            border-radius: 8px;
            border: 1px solid var(--c-blue);
            color: #ffffff;
            background: var(--c-blue);
            text-decoration: none;
            font-size: 0.9rem;
            cursor: pointer;
        }
        .doc-toolbar__btn--ghost {
            background: transparent;
            color: var(--c-blue);
        }
        .doc-paper {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 8mm;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
            position: relative;
        }
        .doc-head { text-align: center; border-bottom: 2px solid var(--c-orange); padding-bottom: 16px; margin-bottom: 20px; }
        .doc-head__eyebrow { text-transform: uppercase; letter-spacing: 0.08em; color: var(--c-blue); font-size: 0.75rem; margin: 0 0 6px; }
        .doc-head__title { font-size: 1.4rem; margin: 0; color: var(--c-blue); letter-spacing: 0.04em; }
        .doc-head__meta { margin: 8px 0 0; font-size: 0.85rem; color: #374151; }
        .doc-body p { line-height: 1.55; }
        .doc-vitals { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 10px 20px; margin: 18px 0; }
        .doc-vitals dt { font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.06em; color: #6b7280; margin: 0; }
        .doc-vitals dd { margin: 0; font-weight: 600; }
        .doc-notice { background: #fef3c7; border-left: 4px solid var(--c-orange); padding: 12px 16px; border-radius: 6px; margin-top: 20px; font-size: 0.9rem; }
        .doc-foot { margin-top: 48px; display: flex; justify-content: flex-end; }
        .doc-sig { text-align: center; min-width: 260px; }
        .doc-sig__line { display: block; border-top: 1px solid #111827; margin-bottom: 6px; height: 1px; }
        .doc-sig__label { font-size: 0.8rem; color: #374151; margin: 0; }
        .doc-fill { border-bottom: 1px dashed #9ca3af; padding: 0 6px; }

        @page {
            size: A4;
            margin: 14mm;
        }
        @media print {
            body { background: #ffffff; font-size: 13.5px; line-height: 1.45; }
            .doc-shell { margin: 0; padding: 0; max-width: none; }
            .doc-toolbar { display: none; }
            .doc-paper { border: 1px solid #000; box-shadow: none; border-radius: 0; padding: 6mm 7mm; }
        }
    </style>
</head>
<body>
    <div class="doc-shell">
        <div class="doc-toolbar" role="toolbar" aria-label="Certificate actions">
            <p class="doc-toolbar__title">Certificate #{{ $certificate->id }} — {{ $certificate->type_label }}</p>
            <div>
                <a href="javascript:window.print()" class="doc-toolbar__btn">Print / Save as PDF</a>
            </div>
        </div>

        <article class="doc-paper">
            <header class="doc-head">
                <p class="doc-head__eyebrow">Palawan State University — Quezon Campus</p>
                <h1 class="doc-head__title">
                    @if ($isClearance)
                        IT HEALTH CLEARANCE
                    @elseif ($isMCReferral)
                        IT REFERRAL FOR MEDICAL CERTIFICATE
                    @elseif ($isMedCert)
                        MEDICAL CERTIFICATE REQUEST
                    @else
                        {{ strtoupper($certificate->type_label) }}
                    @endif
                </h1>
                <p class="doc-head__meta">Issued on <strong>{{ $certificate->created_at?->format('F j, Y') }}</strong></p>
            </header>

            <section class="doc-body">
                @if ($isClearance)
                    <p>
                        This is to certify that
                        <strong>{{ $patient?->full_name ?: '—' }}</strong>,
                        {{ $patient?->age ?? '—' }} years old, {{ $patient ? ucfirst($patient->sex) : '—' }},
                        of program/year <strong>{{ $patient?->department_or_course ?: '—' }}</strong>,
                        has been assessed and examined at the PSU Quezon Campus Medical Clinic
                        for health assessment.
                    </p>
                @else
                    <dl class="doc-vitals">
                        <div><dt>Name</dt><dd>{{ $patient?->full_name ?: '—' }}</dd></div>
                        <div><dt>Age</dt><dd>{{ $patient?->age ?? '—' }}</dd></div>
                        <div><dt>Sex</dt><dd>{{ $patient ? ucfirst($patient->sex) : '—' }}</dd></div>
                        <div><dt>Program / Year</dt><dd>{{ $patient?->department_or_course ?: '—' }}</dd></div>
                        <div><dt>Address</dt><dd>{{ $patient?->address ?: '—' }}</dd></div>
                    </dl>
                    <p>
                        {{ $certificate->type_label }} needed for
                        <strong class="doc-fill">{{ $certificate->purpose ?: '_______________' }}</strong>
                        @if ($certificate->related_event_date)
                            on <strong class="doc-fill">{{ $certificate->related_event_date->format('F j, Y') }}</strong>.
                        @endif
                    </p>
                @endif

                <dl class="doc-vitals">
                    <div><dt>BP</dt><dd>{{ $visit?->blood_pressure ?: '—' }}</dd></div>
                    <div><dt>Pulse</dt><dd>{{ $visit?->pulse_rate ?: '—' }}</dd></div>
                    <div><dt>Respiration</dt><dd>{{ $visit?->respiratory_rate ?: '—' }}</dd></div>
                    <div><dt>O₂ Saturation</dt><dd>{{ $visit?->oxygen_saturation ?: '—' }}</dd></div>
                    <div><dt>Temperature</dt><dd>{{ $visit?->temperature ?: '—' }}</dd></div>
                    <div><dt>Height</dt><dd>{{ $visit?->height ?: '—' }}</dd></div>
                    <div><dt>Weight</dt><dd>{{ $visit?->weight ?: '—' }}</dd></div>
                </dl>

                @if ($certificate->remarks)
                    <p><strong>Remarks:</strong> {{ $certificate->remarks }}</p>
                @endif

                @if ($isClearance && $showDisclaimer)
                    <div class="doc-notice">
                        This certifies that the client named above has been assessed and examined at the
                        <strong>PSU Quezon Campus Medical Clinic</strong> for health assessment.
                        {{ $hcDisclaimer }}
                    </div>
                @endif
            </section>

            <footer class="doc-foot">
                <div class="doc-sig">
                    <span class="doc-sig__line" aria-hidden="true"></span>
                    <p class="doc-sig__label">
                        {{ $certificate->approver?->name ?: 'Cluster Nurse / Attending' }}
                    </p>
                </div>
            </footer>
        </article>
    </div>
</body>
</html>
