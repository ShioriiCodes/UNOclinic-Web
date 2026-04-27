@php
    $patient = $visit->patient;
    $attendant = $visit->attendant;
    $blank = '________________';

    $fullName = trim((string) ($patient?->full_name ?? ''));
    if ($fullName === '') {
        $nameParts = array_filter([
            $patient?->first_name,
            $patient?->middle_name,
            $patient?->last_name,
            $patient?->suffix,
        ]);
        $fullName = trim(implode(' ', $nameParts));
    }

    $age = null;
    if (! is_null($patient?->age)) {
        $age = $patient->age;
    } elseif ($patient?->birth_date) {
        $age = \Illuminate\Support\Carbon::parse($patient->birth_date)->age;
    }

    $visitDate = $visit->visit_date?->format('F d, Y');
    $sex = $patient?->sex ? ucfirst($patient->sex) : null;
    $address = $patient?->address ?: $patient?->display_home_address;
    $programYear = $patient?->department_or_course;
    $nurseName = $attendant?->name;
    $nursePosition = $attendant?->role?->name ? ucfirst($attendant->role->name) : 'Nurse / Authorized Staff';

    $chiefComplaint = trim((string) ($visit->chief_complaint ?? ''));
    $actionTaken = trim((string) ($visit->action_taken ?: $visit->treatment));
    $medicationsGiven = trim((string) ($visit->medications_given ?? ''));
    $healthTeachings = trim((string) ($visit->health_teachings ?? ''));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Form - Visit #{{ $visit->id }}</title>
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
        .document-shell {
            width: 100%;
            max-width: 190mm;
            margin: 12px auto 24px;
            padding: 0;
        }
        .no-print { margin: 10px 0 12px; }
        .actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .print-btn {
            padding: 7px 14px;
            border: 1px solid #000;
            background: #fff;
            color: #000;
            font-size: 12px;
            cursor: pointer;
        }
        .print-note {
            font-size: 11px;
        }
        .form-paper {
            border: 1px solid #000;
            padding: 8mm;
        }
        .header-top {
            text-align: center;
            margin-bottom: 6px;
        }
        .header-top h1,
        .header-top h2,
        .header-top h3 {
            margin: 0;
            line-height: 1.2;
        }
        .header-top h1 { font-size: 14px; font-weight: 700; }
        .header-top h2 { font-size: 13px; font-weight: 700; }
        .header-top h3 { font-size: 14px; letter-spacing: 0.4px; margin-top: 4px; }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin: 7px 0 10px;
            font-size: 11.5px;
        }
        .meta-table td {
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
        .vitals-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 6px 10px;
        }
        .text-block {
            margin-top: 6px;
        }
        .text-block:first-child { margin-top: 0; }
        .text-block-label {
            font-weight: 700;
            margin-bottom: 3px;
        }
        .text-block-value {
            border: 1px solid #000;
            min-height: 40px;
            padding: 5px 6px;
            white-space: pre-wrap;
            word-break: break-word;
        }
        .signature-wrap {
            margin-top: 14px;
            display: flex;
            justify-content: flex-end;
        }
        .signature-box {
            width: 78mm;
            text-align: center;
        }
        .signature-line {
            border-bottom: 1px solid #000;
            min-height: 20px;
            padding-top: 4px;
            margin-bottom: 3px;
        }
        .signature-caption { font-size: 11px; }
        @page {
            size: A4;
            margin: 14mm;
        }
        @media print {
            body { font-size: 13.5px; line-height: 1.45; }
            .no-print { display: none; }
            .document-shell {
                margin: 0;
                max-width: none;
                width: auto;
                padding: 0;
            }
            .form-paper { border: 1px solid #000; padding: 6mm 7mm; }
        }
    </style>
</head>
<body>
    <div class="document-shell">
        <div class="no-print">
            <div class="actions">
                <button class="print-btn" onclick="window.print()">Print Form</button>
                <button class="print-btn" onclick="window.print()">Download as PDF</button>
                <span class="print-note">Tip: In the print dialog, choose Destination: <strong>Save as PDF</strong>.</span>
            </div>
        </div>

        <article class="form-paper" aria-label="PSU Quezon Medical Clinic Client Form">
            <header class="header-top">
                <h1>Palawan State University QUEZON CAMPUS</h1>
                <h2>Medical Clinic</h2>
                <h3>CLIENT FORM</h3>
            </header>

            <table class="meta-table" role="presentation">
                <tr>
                    <td><strong>Doc. Ref No.:</strong> PSU-QC-HS-003</td>
                    <td><strong>Effectivity Date:</strong> 07-07-2025</td>
                </tr>
                <tr>
                    <td><strong>Revision No.:</strong> 000</td>
                    <td><strong>Page No.:</strong> 1 of 1</td>
                </tr>
            </table>

            <section class="section">
                <div class="section-title">Patient / Visit Information</div>
                <div class="section-body">
                    <div class="grid-two">
                        <div class="field">
                            <span class="field-label">Date:</span>
                            <span class="field-value">{{ $visitDate ?: $blank }}</span>
                        </div>
                        <div class="field">
                            <span class="field-label">Name:</span>
                            <span class="field-value">{{ $fullName !== '' ? $fullName : $blank }}</span>
                        </div>
                        <div class="field">
                            <span class="field-label">Age:</span>
                            <span class="field-value">{{ ! is_null($age) ? $age : $blank }}</span>
                        </div>
                        <div class="field">
                            <span class="field-label">Sex:</span>
                            <span class="field-value">{{ $sex ?: $blank }}</span>
                        </div>
                        <div class="field" style="grid-column: 1 / -1;">
                            <span class="field-label">Address:</span>
                            <span class="field-value">{{ $address ?: $blank }}</span>
                        </div>
                        <div class="field" style="grid-column: 1 / -1;">
                            <span class="field-label">Program, Year:</span>
                            <span class="field-value">{{ $programYear ?: $blank }}</span>
                        </div>
                    </div>
                </div>
            </section>

            <section class="section">
                <div class="section-title">Vital Signs</div>
                <div class="section-body">
                    <div class="vitals-grid">
                        <div class="field"><span class="field-label">BP:</span><span class="field-value">{{ $visit->blood_pressure ?: $blank }}</span></div>
                        <div class="field"><span class="field-label">Height:</span><span class="field-value">{{ $visit->height ?: $blank }}</span></div>
                        <div class="field"><span class="field-label">Temperature:</span><span class="field-value">{{ $visit->temperature ?: $blank }}</span></div>
                        <div class="field"><span class="field-label">Weight:</span><span class="field-value">{{ $visit->weight ?: $blank }}</span></div>
                        <div class="field"><span class="field-label">Pulse Rate:</span><span class="field-value">{{ $visit->pulse_rate ?: $blank }}</span></div>
                        <div class="field"><span class="field-label">Oxygen Saturation:</span><span class="field-value">{{ $visit->oxygen_saturation ?: $blank }}</span></div>
                        <div class="field"><span class="field-label">Respiratory Rate:</span><span class="field-value">{{ $visit->respiratory_rate ?: $blank }}</span></div>
                    </div>
                </div>
            </section>

            <section class="section">
                <div class="section-title">Consultation Details</div>
                <div class="section-body">
                    <div class="text-block">
                        <div class="text-block-label">Chief Complaint</div>
                        <div class="text-block-value">{{ $chiefComplaint !== '' ? $chiefComplaint : $blank }}</div>
                    </div>
                    <div class="text-block">
                        <div class="text-block-label">Action Taken</div>
                        <div class="text-block-value">{{ $actionTaken !== '' ? $actionTaken : $blank }}</div>
                    </div>
                    <div class="text-block">
                        <div class="text-block-label">Medications Given</div>
                        <div class="text-block-value">{{ $medicationsGiven !== '' ? $medicationsGiven : $blank }}</div>
                    </div>
                    <div class="text-block">
                        <div class="text-block-label">Health Teachings</div>
                        <div class="text-block-value">{{ $healthTeachings !== '' ? $healthTeachings : $blank }}</div>
                    </div>
                </div>
            </section>

            <div class="signature-wrap">
                <div class="signature-box">
                    <div class="signature-line">{{ $nurseName ?: $blank }}</div>
                    <div class="signature-caption">{{ $nursePosition ?: 'Nurse / Authorized Staff' }}</div>
                </div>
            </div>
        </article>
    </div>
</body>
</html>
