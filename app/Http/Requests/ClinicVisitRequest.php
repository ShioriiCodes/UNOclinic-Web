<?php

namespace App\Http\Requests;

use App\Models\ClinicVisit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for store/update on ClinicVisit. Only admin + staff hit
 * these endpoints; clients use ClientVisitController which is read-only.
 */
class ClinicVisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null
            && ($this->user()->isAdmin() || $this->user()->isStaff());
    }

    public function rules(): array
    {
        return [
            /* --- Patient & timing --- */
            'patient_id'    => ['required', 'integer', Rule::exists('patients', 'id')],
            'visit_date'    => ['required', 'date', 'before_or_equal:today', 'after:2000-01-01'],
            'visit_time'    => ['required', 'date_format:H:i'],

            /* --- Consultation details (IT Client Form, section 3) --- */
            'chief_complaint'   => ['required', 'string', 'max:2000'],
            'action_taken'      => ['nullable', 'string', 'max:2000'],
            'medications_given' => ['nullable', 'string', 'max:2000'],
            'health_teachings'  => ['nullable', 'string', 'max:2000'],
            'assessment'        => ['nullable', 'string', 'max:2000'],
            'treatment'         => ['nullable', 'string', 'max:2000'],
            'notes'             => ['nullable', 'string', 'max:2000'],

            /* --- Vitals (IT Client Form, section 2). Kept as free-form strings
                   so things like "120/80", "36.5 °C", "98%" all work. --- */
            'temperature'       => ['nullable', 'string', 'max:10'],
            'blood_pressure'    => ['nullable', 'string', 'max:15'],
            'pulse_rate'        => ['nullable', 'string', 'max:10'],
            'respiratory_rate'  => ['nullable', 'string', 'max:10'],
            'oxygen_saturation' => ['nullable', 'string', 'max:10'],
            'weight'            => ['nullable', 'string', 'max:10'],
            'height'            => ['nullable', 'string', 'max:10'],

            /* --- Attending staff + status --- */
            'attended_by' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'status'      => ['required', Rule::in(ClinicVisit::STATUSES)],
        ];
    }

    public function attributes(): array
    {
        return [
            'patient_id'        => 'patient',
            'visit_date'        => 'visit date',
            'visit_time'        => 'visit time',
            'chief_complaint'   => 'chief complaint',
            'action_taken'      => 'action taken',
            'medications_given' => 'medications given',
            'health_teachings'  => 'health teachings',
            'blood_pressure'    => 'blood pressure',
            'pulse_rate'        => 'pulse rate',
            'respiratory_rate'  => 'respiratory rate',
            'oxygen_saturation' => 'oxygen saturation',
            'attended_by'       => 'attended by',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Normalize empty strings to nulls on nullable fields so rules
        // like `nullable|string` don't trip on empty input.
        $nullables = [
            'temperature', 'blood_pressure', 'pulse_rate', 'respiratory_rate',
            'oxygen_saturation', 'weight', 'height',
            'assessment', 'action_taken', 'medications_given', 'health_teachings',
            'treatment', 'notes', 'attended_by',
        ];

        $data = [];
        foreach ($nullables as $field) {
            if ($this->has($field) && $this->input($field) === '') {
                $data[$field] = null;
            }
        }

        // visit_time comes from <input type="time"> as "HH:MM" (already H:i).
        // If the browser returned "HH:MM:SS", trim the seconds.
        if ($this->has('visit_time') && is_string($this->input('visit_time'))) {
            $t = trim($this->input('visit_time'));
            if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $t)) {
                $data['visit_time'] = substr($t, 0, 5);
            }
        }

        if ($data) {
            $this->merge($data);
        }
    }
}
