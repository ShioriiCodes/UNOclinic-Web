@php
    use App\Models\PatientAllergy;
    use App\Models\PatientConsent;

    $blank = '______________________';
    $patientName = trim((string) ($patient->full_name ?? ''));
    $age = $patient->age;
    if (is_null($age) && $patient->birth_date) {
        $age = \Illuminate\Support\Carbon::parse($patient->birth_date)->age;
    }

    $parents = $patient->parents ?? collect();
    $guardians = $patient->guardians ?? collect();
    $histories = $patient->medicalHistories ?? collect();
    $allergies = $patient->patientAllergies ?? collect();
    $medications = $patient->medications ?? collect();
    $hospitalizations = $patient->hospitalizations ?? collect();
    $monitorings = $patient->healthMonitorings ?? collect();

    $latestConsent = ($patient->consents ?? collect())
        ->where('consent_type', PatientConsent::TYPE_STUDENT_HEALTH_RECORD)
        ->where('status', PatientConsent::STATUS_ACKNOWLEDGED)
        ->sortByDesc('signed_at')
        ->first();

    $allergyByType = $allergies->groupBy('allergy_type');

    $historyLookup = $histories
        ->filter(fn ($h) => $h->condition)
        ->mapWithKeys(function ($h) {
            $name = mb_strtolower(trim((string) $h->condition->name));
            return [$name => $h];
        });

    $conditionList = [
        'Asthma', 'Measles', 'Chicken Pox', 'Meningitis', 'Chronic Ear Infection',
        'Mumps', 'Diabetes', 'Primary Complex', 'Epilepsy', 'Rubella',
        'Fainting Spells', 'Scoliosis', 'Febrile Convulsions', 'Skin Problems',
        'Heart Disorder', 'Urinary Tract Infections', 'Hepatitis A',
        'Whooping Cough', 'Hepatitis B', 'Others',
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Health Record - {{ $patientName !== '' ? $patientName : ('Patient #' . $patient->id) }}</title>
    <style>
        :root { color-scheme: only light; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #fff;
            color: #000;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 13px;
            line-height: 1.45;
        }
        .doc-shell {
            width: 100%;
            max-width: 190mm;
            margin: 12px auto 24px;
            padding: 0;
        }
        .print-btn {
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
        .head h1 { font-size: 16px; font-weight: 700; }
        .head h2 { font-size: 14px; font-weight: 700; }
        .head h3 { font-size: 14px; letter-spacing: .35px; margin-top: 4px; }
        .meta {
            width: 100%;
            border-collapse: collapse;
            margin: 7px 0 10px;
            font-size: 12.5px;
        }
        .meta td { border: 1px solid #000; padding: 4px 6px; }
        .section {
            border: 1px solid #000;
            margin-top: 8px;
            break-inside: avoid-page;
        }
        .section--flow {
            break-inside: auto;
        }
        .section-title {
            padding: 4px 6px;
            border-bottom: 1px solid #000;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 12.5px;
            letter-spacing: .2px;
        }
        .section-body { padding: 6px; }
        .grid-two {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px 10px;
        }
        .field { display: flex; gap: 5px; align-items: baseline; }
        .field-label { font-weight: 700; white-space: nowrap; }
        .field-value {
            min-width: 0;
            flex: 1;
            border-bottom: 1px solid #000;
            min-height: 16px;
            padding: 0 2px 1px;
            word-break: break-word;
        }
        table.tbl {
            width: 100%;
            border-collapse: collapse;
        }
        .tbl th, .tbl td {
            border: 1px solid #000;
            padding: 4px 5px;
            vertical-align: top;
            font-size: 12px;
        }
        .tbl th { text-align: left; }
        .tbl--contact {
            table-layout: fixed;
        }
        .tbl--contact th,
        .tbl--contact td {
            font-size: 11px;
            padding: 3px 4px;
            word-break: break-word;
        }
        .tbl--contact th:nth-child(1), .tbl--contact td:nth-child(1) { width: 20%; }
        .tbl--contact th:nth-child(2), .tbl--contact td:nth-child(2) { width: 20%; }
        .tbl--contact th:nth-child(3), .tbl--contact td:nth-child(3) { width: 20%; }
        .tbl--contact th:nth-child(4), .tbl--contact td:nth-child(4) { width: 20%; }
        .tbl--contact th:nth-child(5), .tbl--contact td:nth-child(5) { width: 20%; }
        .tbl--monitoring {
            table-layout: fixed;
            border-collapse: collapse;
        }
        .tbl--monitoring th,
        .tbl--monitoring td {
            font-size: 10px;
            padding: 3px 4px;
            text-align: left;
            vertical-align: top;
            word-break: normal;
            overflow-wrap: anywhere;
            line-height: 1.2;
        }
        /* Keep all Section 9 columns visually even. */
        .tbl--monitoring th:nth-child(1), .tbl--monitoring td:nth-child(1) { width: 11.11%; }
        .tbl--monitoring th:nth-child(2), .tbl--monitoring td:nth-child(2) { width: 11.11%; }
        .tbl--monitoring th:nth-child(3), .tbl--monitoring td:nth-child(3) { width: 11.11%; }
        .tbl--monitoring th:nth-child(4), .tbl--monitoring td:nth-child(4) { width: 11.11%; }
        .tbl--monitoring th:nth-child(5), .tbl--monitoring td:nth-child(5) { width: 11.11%; }
        .tbl--monitoring th:nth-child(6), .tbl--monitoring td:nth-child(6) { width: 11.11%; }
        .tbl--monitoring th:nth-child(7), .tbl--monitoring td:nth-child(7) { width: 11.11%; }
        .tbl--monitoring th:nth-child(8), .tbl--monitoring td:nth-child(8) { width: 11.11%; }
        .tbl--monitoring th:nth-child(9), .tbl--monitoring td:nth-child(9) { width: 11.11%; }
        .text-block {
            border: 1px solid #000;
            min-height: 36px;
            padding: 5px 6px;
            white-space: pre-wrap;
            word-break: break-word;
            margin-top: 4px;
        }
        .consent-text { margin: 0 0 6px; text-align: justify; }
        @page {
            size: A4;
            margin: 8mm;
        }
        @media print {
            body { font-size: 15px; line-height: 1.55; }
            .tbl th, .tbl td { font-size: 13.2px; }
            .tbl--contact th,
            .tbl--contact td {
                font-size: 10.8px;
                padding: 2px 3px;
            }
            .tbl--monitoring th,
            .tbl--monitoring td {
                font-size: 9px;
                padding: 2px 3px;
            }
            .no-print { display: none; }
            .doc-shell {
                margin: 0;
                max-width: none;
                width: auto;
                padding: 0;
            }
            .paper { padding: 4mm 5mm; }
        }
    </style>
</head>
<body>
    <div class="doc-shell">
        <button class="no-print print-btn" onclick="window.print()">Print Student Health Record</button>

        <article class="paper">
            <header class="head">
                <h1>Palawan State University QUEZON CAMPUS</h1>
                <h2>Medical Clinic</h2>
                <h3>STUDENT HEALTH RECORD</h3>
            </header>

            <table class="meta" role="presentation">
                <tr>
                    <td><strong>Doc. Ref No.:</strong> PSU-QC-HS-002</td>
                    <td><strong>Effectivity Date:</strong> 07-07-2025</td>
                </tr>
                <tr>
                    <td><strong>Revision No.:</strong> 000</td>
                    <td><strong>Page No.:</strong> 2 of 2</td>
                </tr>
            </table>

            <section class="section">
                <div class="section-title">Section 1 - Personal Information</div>
                <div class="section-body">
                    <div class="grid-two">
                        <div class="field"><span class="field-label">Last Name:</span><span class="field-value">{{ $patient->last_name ?: $blank }}</span></div>
                        <div class="field"><span class="field-label">First Name:</span><span class="field-value">{{ $patient->first_name ?: $blank }}</span></div>
                        <div class="field"><span class="field-label">Middle Name:</span><span class="field-value">{{ $patient->middle_name ?: $blank }}</span></div>
                        <div class="field"><span class="field-label">Sex:</span><span class="field-value">{{ $patient->sex ? ucfirst($patient->sex) : $blank }}</span></div>
                        <div class="field"><span class="field-label">Age:</span><span class="field-value">{{ ! is_null($age) ? $age : $blank }}</span></div>
                        <div class="field"><span class="field-label">Date of Birth:</span><span class="field-value">{{ $patient->birth_date?->format('F d, Y') ?: $blank }}</span></div>
                        <div class="field"><span class="field-label">Place of Birth:</span><span class="field-value">{{ $patient->place_of_birth ?: $blank }}</span></div>
                        <div class="field"><span class="field-label">Mobile No.:</span><span class="field-value">{{ $patient->contact_number ?: $blank }}</span></div>
                        <div class="field"><span class="field-label">Email Address:</span><span class="field-value">{{ $patient->email ?: $blank }}</span></div>
                        <div class="field" style="grid-column:1 / -1;"><span class="field-label">Home Address:</span><span class="field-value">{{ $patient->display_home_address ?: $blank }}</span></div>
                        <div class="field" style="grid-column:1 / -1;"><span class="field-label">Present Address:</span><span class="field-value">{{ $patient->display_present_address ?: $blank }}</span></div>
                        <div class="field" style="grid-column:1 / -1;"><span class="field-label">Program:</span><span class="field-value">{{ $patient->department_or_course ?: $blank }}</span></div>
                    </div>
                </div>
            </section>

            <section class="section">
                <div class="section-title">Section 2 - Parent Information</div>
                <div class="section-body">
                    <table class="tbl tbl--contact">
                        <thead>
                            <tr>
                                <th>Name of Parent</th>
                                <th>Relationship to Student</th>
                                <th>Contact No.</th>
                                <th>Address</th>
                                <th>Occupation</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($parents as $row)
                                <tr>
                                    <td>{{ $row->name ?: $blank }}</td>
                                    <td>{{ $row->relationship_to_student ?: $blank }}</td>
                                    <td>{{ $row->contact_number ?: $blank }}</td>
                                    <td>{{ $row->address ?: $blank }}</td>
                                    <td>{{ $row->occupation ?: $blank }}</td>
                                </tr>
                            @empty
                                <tr><td>{{ $blank }}</td><td>{{ $blank }}</td><td>{{ $blank }}</td><td>{{ $blank }}</td><td>{{ $blank }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="section">
                <div class="section-title">Section 3 - Guardian Information</div>
                <div class="section-body">
                    <table class="tbl tbl--contact">
                        <thead>
                            <tr>
                                <th>Name of Guardian</th>
                                <th>Relationship to Student</th>
                                <th>Contact Number</th>
                                <th>Address</th>
                                <th>Occupation</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($guardians as $row)
                                <tr>
                                    <td>{{ $row->name ?: $blank }}</td>
                                    <td>{{ $row->relationship_to_student ?: $blank }}</td>
                                    <td>{{ $row->contact_number ?: $blank }}</td>
                                    <td>{{ $row->address ?: $blank }}</td>
                                    <td>{{ $row->occupation ?: $blank }}</td>
                                </tr>
                            @empty
                                <tr><td>{{ $blank }}</td><td>{{ $blank }}</td><td>{{ $blank }}</td><td>{{ $blank }}</td><td>{{ $blank }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="section">
                <div class="section-title">Section 4 - Medical History Conditions</div>
                <div class="section-body">
                    <table class="tbl">
                        <thead>
                            <tr>
                                <th style="width: 60%;">Condition</th>
                                <th style="width: 40%;">Date Occurred</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($conditionList as $conditionName)
                                @php
                                    $history = $historyLookup[mb_strtolower($conditionName)] ?? null;
                                @endphp
                                <tr>
                                    <td>{{ $conditionName }}</td>
                                    <td>{{ $history?->date_occurred?->format('F d, Y') ?: $blank }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="section">
                <div class="section-title">Section 5 - Medications Taken Regularly</div>
                <div class="section-body">
                    @if ($medications->isNotEmpty())
                        @foreach ($medications as $med)
                            <div class="text-block">
                                {{ $med->medication_name_or_description ?: '' }}
                                @if($med->dosage) | Dosage: {{ $med->dosage }} @endif
                                @if($med->frequency) | Frequency: {{ $med->frequency }} @endif
                                @if($med->notes) | Notes: {{ $med->notes }} @endif
                            </div>
                        @endforeach
                    @else
                        <div class="text-block">{{ $blank }}</div>
                        <div class="text-block">{{ $blank }}</div>
                    @endif
                </div>
            </section>

            <section class="section">
                <div class="section-title">Section 6 - Allergies</div>
                <div class="section-body">
                    <div class="field"><span class="field-label">Food:</span><span class="field-value">{{ $allergyByType->get(PatientAllergy::TYPE_FOOD, collect())->pluck('allergy_name_or_description')->filter()->join(', ') ?: $blank }}</span></div>
                    <div class="field"><span class="field-label">Medicine:</span><span class="field-value">{{ $allergyByType->get(PatientAllergy::TYPE_MEDICINE, collect())->pluck('allergy_name_or_description')->filter()->join(', ') ?: $blank }}</span></div>
                    <div class="field"><span class="field-label">Others:</span><span class="field-value">{{ $allergyByType->get(PatientAllergy::TYPE_OTHERS, collect())->pluck('allergy_name_or_description')->filter()->join(', ') ?: $blank }}</span></div>
                </div>
            </section>

            <section class="section">
                <div class="section-title">Section 7 - History of Hospitalizations</div>
                <div class="section-body">
                    @if ($hospitalizations->isNotEmpty())
                        @foreach ($hospitalizations as $hosp)
                            <div class="text-block">
                                {{ $hosp->description ?: $blank }}
                                @if ($hosp->hospital_name) | Hospital: {{ $hosp->hospital_name }} @endif
                                @if ($hosp->hospitalization_date) | Date: {{ $hosp->hospitalization_date->format('F d, Y') }} @endif
                                @if ($hosp->notes) | Notes: {{ $hosp->notes }} @endif
                            </div>
                        @endforeach
                    @else
                        <div class="text-block">{{ $blank }}</div>
                        <div class="text-block">{{ $blank }}</div>
                    @endif
                </div>
            </section>

            <section class="section">
                <div class="section-title">Section 8 - Declaration and Data Subject Consent</div>
                <div class="section-body">
                    <p class="consent-text">
                        I certify that the above history is true to the best of my knowledge. I have fully disclosed all medical conditions that may affect my performance as a student of the University.
                    </p>
                    <p class="consent-text">
                        In compliance with the Data Privacy Act of 2012 and its Implementing Rules and Regulations, I voluntarily consent to the collection, processing, and storage of my personal and health information for the purposes of health assessment, treatment, and/or research (in accordance with research ethics guidelines) to improve healthcare services.
                    </p>
                    <div class="grid-two">
                        <div class="field"><span class="field-label">Signed Name:</span><span class="field-value">{{ $latestConsent?->signed_name ?: $blank }}</span></div>
                        <div class="field"><span class="field-label">Date:</span><span class="field-value">{{ $latestConsent?->signed_at?->format('F d, Y') ?: $blank }}</span></div>
                    </div>
                </div>
            </section>

            <section class="section section--flow">
                <div class="section-title">Section 9 - Health Monitoring</div>
                <div class="section-body">
                    <table class="tbl tbl--monitoring">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Blood Pressure</th>
                                <th>Pulse Rate</th>
                                <th>Respiratory<br>Rate</th>
                                <th>Temperature</th>
                                <th>Height (cm)</th>
                                <th>Weight (kg)</th>
                                <th>Body Mass<br>Index</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($monitorings as $m)
                                <tr>
                                    <td>{{ $m->monitoring_date?->format('M d, Y') ?: $blank }}</td>
                                    <td>{{ $m->blood_pressure ?: $blank }}</td>
                                    <td>{{ $m->pulse_rate ?: $blank }}</td>
                                    <td>{{ $m->respiratory_rate ?: $blank }}</td>
                                    <td>{{ $m->temperature ?: $blank }}</td>
                                    <td>{{ ! is_null($m->height) ? $m->height : $blank }}</td>
                                    <td>{{ ! is_null($m->weight) ? $m->weight : $blank }}</td>
                                    <td>{{ ! is_null($m->body_mass_index) ? $m->body_mass_index : $blank }}</td>
                                    <td>{{ $m->remarks ?: $blank }}</td>
                                </tr>
                            @empty
                                @for ($i = 0; $i < 6; $i++)
                                    <tr>
                                        <td>{{ $blank }}</td><td>{{ $blank }}</td><td>{{ $blank }}</td><td>{{ $blank }}</td>
                                        <td>{{ $blank }}</td><td>{{ $blank }}</td><td>{{ $blank }}</td><td>{{ $blank }}</td><td>{{ $blank }}</td>
                                    </tr>
                                @endfor
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </article>
    </div>
</body>
</html>
