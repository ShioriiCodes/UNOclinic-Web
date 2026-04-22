<?php

namespace App\Http\Requests;

use App\Models\Patient;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Single request class used by both store() and update().
 * The unique rule for student_or_employee_id adapts based on whether
 * an existing patient is being updated.
 */
class PatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Route middleware (auth + admin/staff) already gates access.
        // Clients never hit this endpoint, so we can authorize here.
        return $this->user() !== null
            && ($this->user()->isAdmin() || $this->user()->isStaff());
    }

    public function rules(): array
    {
        $patientId = $this->route('patient')?->id;

        return [
            /* --- Basic Information --- */
            'patient_type'  => ['required', Rule::in(Patient::TYPES)],
            'first_name'    => ['required', 'string', 'max:80'],
            'middle_name'   => ['nullable', 'string', 'max:80'],
            'last_name'     => ['required', 'string', 'max:80'],
            'suffix'        => ['nullable', 'string', 'max:15'],
            'sex'           => ['required', Rule::in(Patient::SEXES)],
            'birth_date'    => ['required', 'date', 'before:today', 'after:1900-01-01'],
            'civil_status'  => ['nullable', Rule::in(Patient::CIVIL_STATUSES)],

            /* --- Contact Information --- */
            'contact_number'=> ['required', 'string', 'max:30'],
            'email'         => ['nullable', 'email:rfc', 'max:150'],
            'address'       => ['required', 'string', 'max:255'],
            'home_address'  => ['nullable', 'string', 'max:255'],
            'present_address' => ['nullable', 'string', 'max:255'],
            'place_of_birth'  => ['nullable', 'string', 'max:150'],

            /* --- School Information --- */
            'department_or_course'   => ['required', 'string', 'max:120'],
            'student_or_employee_id' => [
                'nullable', 'string', 'max:50',
                Rule::unique('patients', 'student_or_employee_id')->ignore($patientId),
            ],

            /* --- Emergency Contact --- */
            'emergency_contact_name'   => ['required', 'string', 'max:120'],
            'emergency_contact_number' => ['required', 'string', 'max:30'],

            /* --- Medical Information --- */
            'blood_type'      => ['nullable', Rule::in(Patient::BLOOD_TYPES)],
            'allergies'       => ['nullable', 'string', 'max:1000'],
            'medical_history' => ['nullable', 'string', 'max:2000'],

            /* --- Optional link to a client user account (admin-only in UI) --- */
            'user_id' => [
                'nullable', 'integer',
                Rule::exists('users', 'id'),
                Rule::unique('patients', 'user_id')->ignore($patientId),
            ],

            /* --- Student Health Record consent (create-time acknowledgment) ---
             | The values below are only consumed when creating a new patient.
             | The controller translates them into a patient_consents row. */
            'consent_ack'         => ['nullable', 'accepted'],
            'consent_signed_name' => ['nullable', 'string', 'max:150', 'required_with:consent_ack'],
        ];
    }

    public function attributes(): array
    {
        return [
            'patient_type'              => 'patient type',
            'birth_date'                => 'birth date',
            'civil_status'              => 'civil status',
            'department_or_course'      => 'department / course',
            'student_or_employee_id'    => 'student / employee ID',
            'emergency_contact_name'    => 'emergency contact name',
            'emergency_contact_number'  => 'emergency contact number',
            'blood_type'                => 'blood type',
            'medical_history'           => 'medical history',
            'user_id'                   => 'linked client account',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Normalize empty strings from the form into nulls so nullable
        // fields validate correctly and don't hit unique() with ''.
        $nullables = [
            'middle_name', 'suffix', 'civil_status', 'email',
            'student_or_employee_id', 'blood_type',
            'allergies', 'medical_history', 'user_id',
            'place_of_birth', 'home_address', 'present_address',
            'consent_signed_name',
        ];

        $data = [];
        foreach ($nullables as $field) {
            if ($this->has($field) && $this->input($field) === '') {
                $data[$field] = null;
            }
        }
        if ($data) {
            $this->merge($data);
        }
    }
}
