<?php

namespace App\Http\Requests;

use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validate linking a client-role user account to a patient record.
 *
 * Guarantees:
 *   - Only client-role users can be linked.
 *   - The target patient must exist.
 *   - Patients currently linked to another user are rejected (1:1 link).
 *   - A null `patient_id` unlinks the user.
 */
class LinkPatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return optional($this->user())->isAdmin() === true;
    }

    public function rules(): array
    {
        /** @var User|null $target */
        $target = $this->route('user');

        return [
            'patient_id' => [
                'nullable',
                'integer',
                Rule::exists('patients', 'id'),
            ],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            /** @var User|null $target */
            $target = $this->route('user');
            if (! $target instanceof User) {
                $v->errors()->add('patient_id', 'Invalid user.');
                return;
            }

            if (! $target->isClient()) {
                $v->errors()->add('patient_id', 'Only client-role accounts can be linked to a patient record.');
                return;
            }

            $patientId = $this->input('patient_id');
            if ($patientId === null || $patientId === '') {
                // Unlink operation is always allowed.
                return;
            }

            $patient = Patient::find($patientId);
            if (! $patient) {
                $v->errors()->add('patient_id', 'Patient record not found.');
                return;
            }

            if ($patient->user_id !== null && $patient->user_id !== $target->id) {
                $v->errors()->add('patient_id', 'This patient is already linked to another user account.');
            }
        });
    }

    public function attributes(): array
    {
        return ['patient_id' => 'patient'];
    }

    protected function prepareForValidation(): void
    {
        $pid = $this->input('patient_id');
        $this->merge([
            'patient_id' => $pid === '' ? null : $pid,
        ]);
    }
}
