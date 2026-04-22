@php
    /**
     * Shared patient profile display (used by admin/staff show + client my-record).
     * Expects:
     *   $patient   - Patient model (required)
     *   $readOnly  - bool, default true (client view is always read-only)
     */
    $readOnly = $readOnly ?? true;
@endphp

<header class="patient-profile-header card">
    <div class="patient-profile-header__avatar" aria-hidden="true">{{ $patient->initials ?: '?' }}</div>
    <div class="patient-profile-header__body">
        <div class="patient-profile-header__meta">
            <span class="type-pill type-pill--{{ $patient->patient_type }}">{{ ucfirst($patient->patient_type) }}</span>
            @if ($patient->student_or_employee_id)
                <span class="patient-profile-header__id">ID: {{ $patient->student_or_employee_id }}</span>
            @endif
        </div>
        <h1 class="patient-profile-header__name">{{ $patient->full_name }}</h1>
        <p class="patient-profile-header__sub">
            {{ ucfirst($patient->sex) }} &middot;
            Age {{ $patient->age ?? '—' }} &middot;
            {{ $patient->department_or_course }}
        </p>
    </div>
</header>

<div class="profile-grid">
    {{-- Basic info --}}
    <section class="panel-card" aria-labelledby="p-basic">
        <h2 id="p-basic">Basic information</h2>
        <dl class="detail-grid">
            <div class="detail-row"><dt>First name</dt><dd>{{ $patient->first_name }}</dd></div>
            <div class="detail-row"><dt>Middle name</dt><dd>{{ $patient->middle_name ?: '—' }}</dd></div>
            <div class="detail-row"><dt>Last name</dt><dd>{{ $patient->last_name }}</dd></div>
            <div class="detail-row"><dt>Suffix</dt><dd>{{ $patient->suffix ?: '—' }}</dd></div>
            <div class="detail-row"><dt>Sex</dt><dd>{{ ucfirst($patient->sex) }}</dd></div>
            <div class="detail-row"><dt>Birth date</dt><dd>{{ $patient->birth_date?->format('F j, Y') ?? '—' }}</dd></div>
            <div class="detail-row"><dt>Place of birth</dt><dd>{{ $patient->place_of_birth ?: '—' }}</dd></div>
            <div class="detail-row"><dt>Age</dt><dd>{{ $patient->age ?? '—' }}</dd></div>
            <div class="detail-row"><dt>Civil status</dt><dd>{{ $patient->civil_status ? ucfirst($patient->civil_status) : '—' }}</dd></div>
        </dl>
    </section>

    {{-- Contact info --}}
    <section class="panel-card" aria-labelledby="p-contact">
        <h2 id="p-contact">Contact information</h2>
        <dl class="detail-grid">
            <div class="detail-row"><dt>Contact number</dt><dd>{{ $patient->contact_number }}</dd></div>
            <div class="detail-row"><dt>Email</dt>
                <dd>
                    @if ($patient->email)
                        <a href="mailto:{{ $patient->email }}">{{ $patient->email }}</a>
                    @else — @endif
                </dd>
            </div>
            <div class="detail-row detail-row--full"><dt>Home address</dt><dd>{{ $patient->display_home_address ?: '—' }}</dd></div>
            <div class="detail-row detail-row--full"><dt>Present address</dt><dd>{{ $patient->display_present_address ?: '—' }}</dd></div>
        </dl>
    </section>

    {{-- School info --}}
    <section class="panel-card" aria-labelledby="p-school">
        <h2 id="p-school">School information</h2>
        <dl class="detail-grid">
            <div class="detail-row"><dt>Department / Course</dt><dd>{{ $patient->department_or_course }}</dd></div>
            <div class="detail-row"><dt>Student / Employee ID</dt><dd>{{ $patient->student_or_employee_id ?: '—' }}</dd></div>
        </dl>
    </section>

    {{-- Emergency contact --}}
    <section class="panel-card" aria-labelledby="p-emergency">
        <h2 id="p-emergency">Emergency contact</h2>
        <dl class="detail-grid">
            <div class="detail-row"><dt>Name</dt><dd>{{ $patient->emergency_contact_name }}</dd></div>
            <div class="detail-row"><dt>Number</dt><dd>{{ $patient->emergency_contact_number }}</dd></div>
        </dl>
    </section>

    {{-- Medical info --}}
    <section class="panel-card panel-card--full" aria-labelledby="p-medical">
        <h2 id="p-medical">Medical information</h2>
        <dl class="detail-grid">
            <div class="detail-row"><dt>Blood type</dt><dd>{{ $patient->blood_type ?: '—' }}</dd></div>
            <div class="detail-row detail-row--full">
                <dt>Allergies</dt>
                <dd>{{ $patient->allergies ?: 'None on record.' }}</dd>
            </div>
            <div class="detail-row detail-row--full">
                <dt>Medical history</dt>
                <dd>{!! $patient->medical_history ? nl2br(e($patient->medical_history)) : 'None on record.' !!}</dd>
            </div>
        </dl>
    </section>

    {{-- Audit meta (staff/admin only) --}}
    @unless ($readOnly)
        <section class="panel-card panel-card--full" aria-labelledby="p-audit">
            <h2 id="p-audit">Record meta</h2>
            <dl class="detail-grid">
                <div class="detail-row"><dt>Created by</dt><dd>{{ optional($patient->creator)->name ?? '—' }}</dd></div>
                <div class="detail-row"><dt>Created at</dt><dd>{{ $patient->created_at?->format('M j, Y g:i A') }}</dd></div>
                <div class="detail-row"><dt>Updated by</dt><dd>{{ optional($patient->updater)->name ?? '—' }}</dd></div>
                <div class="detail-row"><dt>Updated at</dt><dd>{{ $patient->updated_at?->format('M j, Y g:i A') }}</dd></div>
                <div class="detail-row detail-row--full">
                    <dt>Linked client account</dt>
                    <dd>
                        @if ($patient->user)
                            {{ $patient->user->name }} &mdash; {{ $patient->user->email }}
                        @else
                            Not linked
                        @endif
                    </dd>
                </div>
            </dl>
        </section>
    @endunless
</div>
