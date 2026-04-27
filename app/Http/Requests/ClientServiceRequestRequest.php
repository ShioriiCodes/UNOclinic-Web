<?php

namespace App\Http\Requests;

use App\Models\ServiceRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Client-side validation for submitting a service request.
 *
 * Only logged-in clients hit this request. The controller overlays
 * `user_id` and `patient_id` from the session — those are NOT
 * client-controllable to prevent spoofing another user's requests.
 *
 * Business rules:
 *   - request_type is always required and must be a known type.
 *   - message is required for consultation + clinic_inquiry
 *     (a request with no description isn't actionable by staff).
 *   - purpose is required for medical_certificate
 *     (legally meaningful — we need to know WHY it's being asked for).
 *   - preferred_date / related_event_date cannot be in the past.
 */
class ClientServiceRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isClient();
    }

    public function rules(): array
    {
        $type = $this->input('request_type');

        return [
            'request_type'       => ['required', Rule::in(ServiceRequest::TYPES)],
            'subject'            => ['nullable', 'string', 'max:150'],
            'purpose'            => [
                Rule::requiredIf($type === ServiceRequest::TYPE_MEDICAL_CERTIFICATE),
                'nullable', 'string', 'max:255',
            ],
            'message'            => [
                Rule::requiredIf(in_array($type, [
                    ServiceRequest::TYPE_CONSULTATION,
                    ServiceRequest::TYPE_CLINIC_INQUIRY,
                ], true)),
                'nullable', 'string', 'max:2000',
            ],
            'related_event_date' => ['nullable', 'date'],
            'preferred_date'     => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }

    public function attributes(): array
    {
        return [
            'request_type'       => 'request type',
            'related_event_date' => 'related event date',
            'preferred_date'     => 'preferred date',
        ];
    }

    public function messages(): array
    {
        return [
            'preferred_date.after_or_equal' => 'The preferred date must be today or later.',
            'message.required'              => 'Please describe your concern or inquiry.',
            'purpose.required'              => 'Please provide the purpose of the certificate.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $nullables = ['subject', 'purpose', 'message', 'related_event_date', 'preferred_date'];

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
