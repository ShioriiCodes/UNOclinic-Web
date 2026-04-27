<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Client self-report intake for visit requests.
 *
 * Clients can submit only symptom/concern details. Official vitals and
 * clinical actions remain encoded by clinic staff during consultation.
 */
class ClientVisitIntakeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isClient();
    }

    public function rules(): array
    {
        return [
            'chief_complaint' => ['required', 'string', 'max:2000'],
            'notes'           => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'chief_complaint' => 'chief complaint',
            'notes'           => 'additional notes',
        ];
    }

    public function messages(): array
    {
        return [
            'chief_complaint.required' => 'Please describe your main concern or symptom.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('notes') && $this->input('notes') === '') {
            $this->merge(['notes' => null]);
        }
    }
}
