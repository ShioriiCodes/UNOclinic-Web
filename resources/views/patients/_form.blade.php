@php
    use App\Models\Patient;

    /**
     * Shared patient create/edit form.
     * Expects:
     *   $area          - 'admin' | 'staff'
     *   $patient       - Patient model (existing or new)
     *   $mode          - 'create' | 'edit'
     *   $linkableUsers - Collection of users available for linking (admin only)
     */
    $mode          = $mode ?? ($patient->exists ? 'edit' : 'create');
    $linkableUsers = $linkableUsers ?? collect();
    $action        = $mode === 'edit'
        ? route("{$area}.patients.update", $patient)
        : route("{$area}.patients.store");

    /** Tiny helper: render the value-or-old pattern for any field. */
    $val = function (string $field, $default = null) use ($patient) {
        return old($field, data_get($patient, $field, $default));
    };

    // Birth date must render as Y-m-d in <input type="date">.
    $birthDate = old('birth_date',
        $patient->birth_date?->format('Y-m-d')
    );
@endphp

<form method="POST" action="{{ $action }}" class="patient-form" novalidate>
    @csrf
    @if ($mode === 'edit')
        @method('PATCH')
    @endif

    {{-- ==================== BASIC INFORMATION ==================== --}}
    <section class="form-section" aria-labelledby="section-basic">
        <header class="form-section__head">
            <h3 id="section-basic">Basic information</h3>
            <p>Who the patient is. Required for all records.</p>
        </header>

        <div class="form-grid">
            <div class="form-group form-group--full">
                <label for="patient_type">Patient type <span class="req">*</span></label>
                <select id="patient_type" name="patient_type" class="form-control @error('patient_type') is-invalid @enderror" required>
                    <option value="">— Select type —</option>
                    @foreach (Patient::TYPES as $t)
                        <option value="{{ $t }}" @selected($val('patient_type') === $t)>{{ ucfirst($t) }}</option>
                    @endforeach
                </select>
                @error('patient_type') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="first_name">First name <span class="req">*</span></label>
                <input type="text" id="first_name" name="first_name" value="{{ $val('first_name') }}" class="form-control @error('first_name') is-invalid @enderror" maxlength="80" required>
                @error('first_name') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="middle_name">Middle name</label>
                <input type="text" id="middle_name" name="middle_name" value="{{ $val('middle_name') }}" class="form-control @error('middle_name') is-invalid @enderror" maxlength="80">
                @error('middle_name') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="last_name">Last name <span class="req">*</span></label>
                <input type="text" id="last_name" name="last_name" value="{{ $val('last_name') }}" class="form-control @error('last_name') is-invalid @enderror" maxlength="80" required>
                @error('last_name') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="suffix">Suffix</label>
                <input type="text" id="suffix" name="suffix" value="{{ $val('suffix') }}" class="form-control @error('suffix') is-invalid @enderror" maxlength="15" placeholder="Jr., Sr., III">
                @error('suffix') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="sex">Sex <span class="req">*</span></label>
                <select id="sex" name="sex" class="form-control @error('sex') is-invalid @enderror" required>
                    <option value="">— Select —</option>
                    @foreach (Patient::SEXES as $s)
                        <option value="{{ $s }}" @selected($val('sex') === $s)>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
                @error('sex') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="birth_date">Birth date <span class="req">*</span></label>
                <input type="date" id="birth_date" name="birth_date" value="{{ $birthDate }}" class="form-control @error('birth_date') is-invalid @enderror" max="{{ now()->toDateString() }}" required>
                @error('birth_date') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="place_of_birth">Place of birth</label>
                <input type="text" id="place_of_birth" name="place_of_birth" value="{{ $val('place_of_birth') }}" class="form-control @error('place_of_birth') is-invalid @enderror" maxlength="150" placeholder="City / Province">
                @error('place_of_birth') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="civil_status">Civil status</label>
                <select id="civil_status" name="civil_status" class="form-control @error('civil_status') is-invalid @enderror">
                    <option value="">— Select —</option>
                    @foreach (Patient::CIVIL_STATUSES as $cs)
                        <option value="{{ $cs }}" @selected($val('civil_status') === $cs)>{{ ucfirst($cs) }}</option>
                    @endforeach
                </select>
                @error('civil_status') <span class="form-error">{{ $message }}</span> @enderror
            </div>
        </div>
    </section>

    {{-- ==================== CONTACT INFORMATION ==================== --}}
    <section class="form-section" aria-labelledby="section-contact">
        <header class="form-section__head">
            <h3 id="section-contact">Contact information</h3>
            <p>How we reach the patient.</p>
        </header>

        <div class="form-grid">
            <div class="form-group">
                <label for="contact_number">Contact number <span class="req">*</span></label>
                <input type="tel" id="contact_number" name="contact_number" value="{{ $val('contact_number') }}" class="form-control @error('contact_number') is-invalid @enderror" maxlength="30" required>
                @error('contact_number') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ $val('email') }}" class="form-control @error('email') is-invalid @enderror" maxlength="150">
                @error('email') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group form-group--full">
                <label for="address">Address <span class="req">*</span></label>
                <input type="text" id="address" name="address" value="{{ $val('address') }}" class="form-control @error('address') is-invalid @enderror" maxlength="255" required>
                <span class="form-hint">Default/main address. Use the fields below to record separate Home vs Present addresses from the Student Health Record form.</span>
                @error('address') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group form-group--full">
                <label for="home_address">Home address</label>
                <input type="text" id="home_address" name="home_address" value="{{ $val('home_address') }}" class="form-control @error('home_address') is-invalid @enderror" maxlength="255" placeholder="Permanent home address">
                @error('home_address') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group form-group--full">
                <label for="present_address">Present address</label>
                <input type="text" id="present_address" name="present_address" value="{{ $val('present_address') }}" class="form-control @error('present_address') is-invalid @enderror" maxlength="255" placeholder="Where the student currently stays">
                @error('present_address') <span class="form-error">{{ $message }}</span> @enderror
            </div>
        </div>
    </section>

    {{-- ==================== SCHOOL INFORMATION ==================== --}}
    <section class="form-section" aria-labelledby="section-school">
        <header class="form-section__head">
            <h3 id="section-school">School information</h3>
            <p>Department/course and campus-issued ID.</p>
        </header>

        <div class="form-grid">
            <div class="form-group">
                <label for="department_or_course">Department / Course <span class="req">*</span></label>
                <input type="text" id="department_or_course" name="department_or_course" value="{{ $val('department_or_course') }}" class="form-control @error('department_or_course') is-invalid @enderror" maxlength="120" required>
                @error('department_or_course') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="student_or_employee_id">Student / Employee ID</label>
                <input type="text" id="student_or_employee_id" name="student_or_employee_id" value="{{ $val('student_or_employee_id') }}" class="form-control @error('student_or_employee_id') is-invalid @enderror" maxlength="50">
                <span class="form-hint">Must be unique across the clinic.</span>
                @error('student_or_employee_id') <span class="form-error">{{ $message }}</span> @enderror
            </div>
        </div>
    </section>

    {{-- ==================== EMERGENCY CONTACT ==================== --}}
    <section class="form-section" aria-labelledby="section-emergency">
        <header class="form-section__head">
            <h3 id="section-emergency">Emergency contact</h3>
            <p>Who to call if the patient is unwell.</p>
        </header>

        <div class="form-grid">
            <div class="form-group">
                <label for="emergency_contact_name">Contact name <span class="req">*</span></label>
                <input type="text" id="emergency_contact_name" name="emergency_contact_name" value="{{ $val('emergency_contact_name') }}" class="form-control @error('emergency_contact_name') is-invalid @enderror" maxlength="120" required>
                @error('emergency_contact_name') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="emergency_contact_number">Contact number <span class="req">*</span></label>
                <input type="tel" id="emergency_contact_number" name="emergency_contact_number" value="{{ $val('emergency_contact_number') }}" class="form-control @error('emergency_contact_number') is-invalid @enderror" maxlength="30" required>
                @error('emergency_contact_number') <span class="form-error">{{ $message }}</span> @enderror
            </div>
        </div>
    </section>

    {{-- ==================== MEDICAL INFORMATION ==================== --}}
    <section class="form-section" aria-labelledby="section-medical">
        <header class="form-section__head">
            <h3 id="section-medical">Medical information</h3>
            <p>Kept confidential. Used by clinic staff only.</p>
        </header>

        <div class="form-grid">
            <div class="form-group">
                <label for="blood_type">Blood type</label>
                <select id="blood_type" name="blood_type" class="form-control @error('blood_type') is-invalid @enderror">
                    <option value="">— Select —</option>
                    @foreach (Patient::BLOOD_TYPES as $bt)
                        <option value="{{ $bt }}" @selected($val('blood_type') === $bt)>{{ $bt }}</option>
                    @endforeach
                </select>
                @error('blood_type') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group form-group--full">
                <label for="allergies">Allergies</label>
                <textarea id="allergies" name="allergies" rows="3" class="form-control @error('allergies') is-invalid @enderror" maxlength="1000" placeholder="e.g. penicillin, peanuts">{{ $val('allergies') }}</textarea>
                @error('allergies') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group form-group--full">
                <label for="medical_history">Medical history</label>
                <textarea id="medical_history" name="medical_history" rows="4" class="form-control @error('medical_history') is-invalid @enderror" maxlength="2000" placeholder="Known conditions, past surgeries, regular medications…">{{ $val('medical_history') }}</textarea>
                @error('medical_history') <span class="form-error">{{ $message }}</span> @enderror
            </div>
        </div>
    </section>

    {{-- ==================== ADMIN-ONLY: LINK USER ACCOUNT ==================== --}}
    @if ($area === 'admin')
        <section class="form-section" aria-labelledby="section-link">
            <header class="form-section__head">
                <h3 id="section-link">Linked client account <span class="form-section__tag">Optional</span></h3>
                <p>Let a registered client log in and view this record as their own.</p>
            </header>

            <div class="form-grid">
                <div class="form-group form-group--full">
                    <label for="user_id">Client account</label>
                    <select id="user_id" name="user_id" class="form-control @error('user_id') is-invalid @enderror">
                        <option value="">— Not linked —</option>
                        @if ($patient->user_id && !$linkableUsers->contains('id', $patient->user_id) && $patient->user)
                            <option value="{{ $patient->user_id }}" @selected((int) $val('user_id') === $patient->user_id)>
                                {{ $patient->user->name }} ({{ $patient->user->email }}) — current link
                            </option>
                        @endif
                        @foreach ($linkableUsers as $u)
                            <option value="{{ $u->id }}" @selected((int) $val('user_id') === $u->id)>
                                {{ $u->name }} ({{ $u->email }})
                            </option>
                        @endforeach
                    </select>
                    <span class="form-hint">Only unlinked client users are listed.</span>
                    @error('user_id') <span class="form-error">{{ $message }}</span> @enderror
                </div>
            </div>
        </section>
    @endif

    {{-- ================ DATA SUBJECT CONSENT (create-time) ================ --}}
    @if ($mode === 'create')
        <section class="form-section" aria-labelledby="section-consent">
            <header class="form-section__head">
                <h3 id="section-consent">Declaration and Data Subject Consent <span class="form-section__tag">Optional but recommended</span></h3>
                <p>Matches the declaration on the Student Health Record form. Tick the box and type the student’s full name to log an acknowledgement.</p>
            </header>

            <div class="form-grid">
                <div class="form-group form-group--full">
                    <label class="consent-check">
                        <input type="checkbox" name="consent_ack" value="1" @checked(old('consent_ack'))>
                        <span>
                            I certify that the information provided is true and correct.
                            I give my consent to PSU Quezon Campus Medical Clinic to collect
                            and process my personal and health information for the purpose
                            of medical care, in accordance with the Data Privacy Act.
                        </span>
                    </label>
                    @error('consent_ack') <span class="form-error">{{ $message }}</span> @enderror
                </div>

                <div class="form-group form-group--full">
                    <label for="consent_signed_name">Signed name</label>
                    <input type="text" id="consent_signed_name" name="consent_signed_name" value="{{ old('consent_signed_name') }}" class="form-control @error('consent_signed_name') is-invalid @enderror" maxlength="150" placeholder="Full name as it appears on the form">
                    <span class="form-hint">Required only when the acknowledgement box above is ticked.</span>
                    @error('consent_signed_name') <span class="form-error">{{ $message }}</span> @enderror
                </div>
            </div>
        </section>
    @endif

    {{-- ==================== ACTIONS ==================== --}}
    <div class="form-actions">
        <a href="{{ route("{$area}.patients.index") }}" class="btn btn-outline">Cancel</a>
        <button type="submit" class="btn btn-primary" data-btn-loading data-loading-text="Saving…">
            {{ $mode === 'edit' ? 'Save changes' : 'Create patient' }}
        </button>
    </div>
</form>
