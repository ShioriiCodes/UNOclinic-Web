@php
    $patient = $referral->patient;
    $visit = $referral->visit;
    $creator = $referral->creator;
    $blank = '______________________';

    $fullName = trim((string) ($patient?->full_name ?? ''));
    if ($fullName === '') {
        $fullName = trim(implode(' ', array_filter([
            $patient?->first_name,
            $patient?->middle_name,
            $patient?->last_name,
            $patient?->suffix,
        ])));
    }

    $age = $patient?->age;
    if (is_null($age) && $patient?->birth_date) {
        $age = \Illuminate\Support\Carbon::parse($patient->birth_date)->age;
    }

    $sex = $patient?->sex ? ucfirst($patient->sex) : null;
    $address = $patient?->address ?: $patient?->display_home_address;
    $programYear = $patient?->department_or_course;

    $referralDate = $referral->referral_date?->format('F d, Y')
        ?: $referral->created_at?->format('F d, Y');

    $chiefComplaint = trim((string) ($visit?->chief_complaint ?? ''));
    $findings = trim((string) ($visit?->assessment ?? ''));
    $actionTaken = trim((string) ($visit?->action_taken ?: $visit?->treatment));

    $signatoryName = $creator?->name ?: ($settings['authorized_signatory_name'] ?? null);
    $signatoryPosition = $creator?->role?->name
        ? ucfirst((string) $creator->role->name)
        : ($settings['authorized_signatory_position'] ?? null);
    $signatoryLicense = $settings['authorized_signatory_license_no'] ?? null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Referral #{{ $referral->id }}</title>
    <style>
        :root { color-scheme: only light; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #fff;
            color: #000;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            line-height: 1.35;
        }
        .doc-shell {
            width: 100%;
            max-width: 190mm;
            margin: 12px auto 24px;
            padding: 0;
        }
        .no-print {
            margin: 10px 0 12px;
            padding: 7px 14px;
            border: 1px solid #000;
            background: #fff;
            color: #000;
            font-size: 12px;
            cursor: pointer;
        }
        .paper {
            border: 1px solid #000;
            padding: 8mm;
        }
        .head { text-align: center; margin-bottom: 6px; }
        .head h1, .head h2, .head h3 { margin: 0; line-height: 1.2; }
        .head h1 { font-size: 14px; font-weight: 700; }
        .head h2 { font-size: 13px; font-weight: 700; }
        .head h3 { font-size: 13px; letter-spacing: 0.35px; margin-top: 4px; }
        .meta {
            width: 100%;
            border-collapse: collapse;
            margin: 7px 0 10px;
            font-size: 11.5px;
        }
        .meta td {
            border: 1px solid #000;
            padding: 4px 6px;
            vertical-align: middle;
        }
        .section {
            border: 1px solid #000;
            margin-top: 8px;
        }
        .section-title {
            padding: 4px 6px;
            border-bottom: 1px solid #000;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            font-size: 11.5px;
        }
        .section-body { padding: 6px; }
        .grid-two {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px 10px;
        }
        .field {
            display: flex;
            gap: 5px;
            align-items: baseline;
        }
        .field-label { white-space: nowrap; font-weight: 700; }
        .field-value {
            min-width: 0;
            flex: 1;
            border-bottom: 1px solid #000;
            min-height: 16px;
            padding: 0 2px 1px;
            word-break: break-word;
        }
        .text-block { margin-top: 6px; }
        .text-block:first-child { margin-top: 0; }
        .text-label { font-weight: 700; margin-bottom: 3px; }
        .text-value {
            border: 1px solid #000;
            min-height: 34px;
            padding: 5px 6px;
            white-space: pre-wrap;
            word-break: break-word;
        }
        .statement {
            margin-top: 10px;
            border: 1px solid #000;
            padding: 8px;
            text-align: justify;
            font-weight: 600;
        }
        .signature-wrap {
            margin-top: 14px;
            display: flex;
            justify-content: flex-end;
        }
        .signature-box {
            width: 84mm;
            text-align: center;
        }
        .signature-line {
            border-bottom: 1px solid #000;
            min-height: 20px;
            padding-top: 4px;
            margin-bottom: 3px;
        }
        .signature-caption {
            font-size: 11px;
            line-height: 1.25;
        }
        @page {
            size: A4;
            margin: 14mm;
        }
        @media print {
            body { font-size: 13.5px; line-height: 1.45; }
            .no-print { display: none; }
            .doc-shell {
                margin: 0;
                max-width: none;
                width: auto;
                padding: 0;
            }
            .paper { padding: 6mm 7mm; }
        }
    </style>
</head>
<body>
    <div class="doc-shell">
        <button class="no-print" onclick="window.print()">Print Referral</button>

        <article class="paper" aria-label="Referral for Further Medical Management">
            <header class="head">
                <h1>Palawan State University QUEZON CAMPUS</h1>
                <h2>Medical Clinic</h2>
                <h3>REFERRAL FOR FURTHER MEDICAL MANAGEMENT</h3>
            </header>

            <table class="meta" role="presentation">
                <tr>
                    <td><strong>Doc. Ref No.:</strong> PSU-QC-HS-004</td>
                    <td><strong>Effectivity Date:</strong> 07-07-2025</td>
                </tr>
                <tr>
                    <td><strong>Revision No.:</strong> 000</td>
                    <td><strong>Page No.:</strong> 1 of 1</td>
                </tr>
            </table>

            <section class="section">
                <div class="section-title">Patient Information</div>
                <div class="section-body">
                    <div class="grid-two">
                        <div class="field"><span class="field-label">Date:</span><span class="field-value">{{ $referralDate ?: $blank }}</span></div>
                        <div class="field"><span class="field-label">Name:</span><span class="field-value">{{ $fullName !== '' ? $fullName : $blank }}</span></div>
                        <div class="field"><span class="field-label">Age:</span><span class="field-value">{{ ! is_null($age) ? $age : $blank }}</span></div>
                        <div class="field"><span class="field-label">Sex:</span><span class="field-value">{{ $sex ?: $blank }}</span></div>
                        <div class="field" style="grid-column: 1 / -1;"><span class="field-label">Address:</span><span class="field-value">{{ $address ?: $blank }}</span></div>
                        <div class="field" style="grid-column: 1 / -1;"><span class="field-label">Program / Year:</span><span class="field-value">{{ $programYear ?: $blank }}</span></div>
                    </div>
                </div>
            </section>

            <section class="section">
                <div class="section-title">Referral Details</div>
                <div class="section-body">
                    <div class="text-block">
                        <div class="text-label">Referred To (Hospital / Doctor)</div>
                        <div class="text-value">{{ $referral->referred_to ?: $blank }}</div>
                    </div>
                    <div class="text-block">
                        <div class="text-label">Reason for Referral</div>
                        <div class="text-value">{{ $referral->reason ?: $blank }}</div>
                    </div>
                    <div class="text-block">
                        <div class="text-label">Chief Complaint</div>
                        <div class="text-value">{{ $chiefComplaint !== '' ? $chiefComplaint : $blank }}</div>
                    </div>
                    <div class="text-block">
                        <div class="text-label">Findings / Assessment</div>
                        <div class="text-value">{{ $findings !== '' ? $findings : $blank }}</div>
                    </div>
                    <div class="text-block">
                        <div class="text-label">Action Taken</div>
                        <div class="text-value">{{ $actionTaken !== '' ? $actionTaken : $blank }}</div>
                    </div>
                </div>
            </section>

            <div class="statement">
                This is to refer the above-mentioned patient for further medical evaluation and management.
            </div>

            <div class="signature-wrap">
                <div class="signature-box">
                    <div class="signature-line">{{ $signatoryName ?: $blank }}</div>
                    <div class="signature-caption">
                        {{ $signatoryPosition ?: 'Nurse / Authorized Staff' }}<br>
                        License No.: {{ $signatoryLicense ?: $blank }}
                    </div>
                </div>
            </div>
        </article>
    </div>
</body>
</html>
