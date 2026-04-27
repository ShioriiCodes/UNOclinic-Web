<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SettingsUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'clinic_name'                     => ['nullable', 'string', 'max:150'],
            'campus_name'                     => ['nullable', 'string', 'max:180'],
            'clinic_address'                  => ['nullable', 'string', 'max:255'],
            'clinic_contact_number'           => ['nullable', 'string', 'max:40'],
            'clinic_email'                    => ['nullable', 'email', 'max:150'],
            'clinic_logo'                     => ['nullable', 'string', 'max:255'],

            'authorized_signatory_name'       => ['nullable', 'string', 'max:150'],
            'authorized_signatory_position'   => ['nullable', 'string', 'max:150'],
            'authorized_signatory_license_no' => ['nullable', 'string', 'max:80'],
            'health_clearance_disclaimer'     => ['nullable', 'string', 'max:1000'],
            'clinic_footer_text'              => ['nullable', 'string', 'max:500'],

            'expiry_warning_days'             => ['nullable', 'integer', 'min:1', 'max:365'],
            'default_reorder_level'           => ['nullable', 'integer', 'min:0', 'max:100000'],
            'maintenance_note'                => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $nullableFields = [
            'clinic_name',
            'campus_name',
            'clinic_address',
            'clinic_contact_number',
            'clinic_email',
            'clinic_logo',
            'authorized_signatory_name',
            'authorized_signatory_position',
            'authorized_signatory_license_no',
            'health_clearance_disclaimer',
            'clinic_footer_text',
            'expiry_warning_days',
            'default_reorder_level',
            'maintenance_note',
        ];

        $data = [];
        foreach ($nullableFields as $field) {
            if ($this->has($field) && $this->input($field) === '') {
                $data[$field] = null;
            }
        }
        if (! empty($data)) {
            $this->merge($data);
        }
    }
}

