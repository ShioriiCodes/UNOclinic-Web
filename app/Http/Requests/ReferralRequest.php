<?php

namespace App\Http\Requests;

use App\Models\Referral;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for create/update on Referral. Only admin + staff hit
 * these endpoints — clients use ClientReferralController which is
 * read-only.
 */
class ReferralRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null
            && ($this->user()->isAdmin() || $this->user()->isStaff());
    }

    public function rules(): array
    {
        return [
            'patient_id'     => ['required', 'integer', Rule::exists('patients', 'id')],
            'visit_id'       => ['nullable', 'integer', Rule::exists('clinic_visits', 'id')],

            'referred_to'    => ['required', 'string', 'max:150'],
            'reason'         => ['required', 'string', 'max:2000'],
            'referral_date'  => ['required', 'date'],

            'status'         => ['required', Rule::in(Referral::STATUSES)],

            'follow_up_date' => ['nullable', 'date', 'after_or_equal:referral_date'],
            'notes'          => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'patient_id'     => 'patient',
            'visit_id'       => 'linked clinic visit',
            'referred_to'    => 'referred to',
            'referral_date'  => 'referral date',
            'follow_up_date' => 'follow-up date',
        ];
    }

    protected function prepareForValidation(): void
    {
        $nullables = ['visit_id', 'follow_up_date', 'notes'];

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
