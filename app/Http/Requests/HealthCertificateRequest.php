<?php

namespace App\Http\Requests;

use App\Models\HealthCertificate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for create/update on HealthCertificate. Only admin + staff
 * hit these endpoints — clients use ClientCertificateController which
 * is read-only.
 */
class HealthCertificateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null
            && ($this->user()->isAdmin() || $this->user()->isStaff());
    }

    public function rules(): array
    {
        return [
            'patient_id'       => ['required', 'integer', Rule::exists('patients', 'id')],
            'visit_id'         => ['nullable', 'integer', Rule::exists('clinic_visits', 'id')],

            'certificate_type'    => ['required', Rule::in(HealthCertificate::TYPES)],

            // Keep purpose required to match DB constraint and to show a
            // proper field validation error before insert.
            'purpose' => ['required', 'string', 'max:255'],

            'request_source'      => ['nullable', Rule::in(HealthCertificate::SOURCES)],
            'related_event_date'  => ['nullable', 'date'],

            'status'              => ['required', Rule::in(HealthCertificate::STATUSES)],
            'remarks'             => ['nullable', 'string', 'max:2000'],
            'file_path'           => ['nullable', 'string', 'max:255'],

            // Approval fields are managed by separate approve/release actions.
            // We accept them here too so admin can correct past records, but
            // they're all nullable.
            'approved_by'      => ['nullable', 'integer', Rule::exists('users', 'id')],
            'approved_at'      => ['nullable', 'date'],
            'released_at'      => ['nullable', 'date'],
        ];
    }

    public function attributes(): array
    {
        return [
            'patient_id'          => 'patient',
            'visit_id'            => 'linked clinic visit',
            'certificate_type'    => 'certificate type',
            'request_source'      => 'request source',
            'related_event_date'  => 'event / activity date',
            'approved_by'         => 'approved by',
            'approved_at'         => 'approval date',
            'released_at'         => 'release date',
        ];
    }

    public function messages(): array
    {
        return [
            'purpose.required' => 'Please fill in the Purpose field.',
            'patient_id.required' => 'Please select a patient.',
            'certificate_type.required' => 'Please select a certificate type.',
            'status.required' => 'Please select a status.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $nullables = [
            'visit_id', 'remarks', 'file_path',
            'approved_by', 'approved_at', 'released_at',
            'request_source', 'related_event_date',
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
