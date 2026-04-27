<?php

namespace App\Http\Requests;

use App\Models\ServiceRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Admin/staff processing form for a ServiceRequest.
 *
 * Narrower than the client form on purpose: processors only touch
 * remarks and the status. The request content (type, subject,
 * purpose, message, dates) is owned by the client and must not be
 * rewritten by the clinic.
 */
class ServiceRequestProcessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null
            && ($this->user()->isAdmin() || $this->user()->isStaff());
    }

    public function rules(): array
    {
        return [
            'status'        => ['required', Rule::in(ServiceRequest::STATUSES)],
            'admin_remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'admin_remarks' => 'remarks',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('admin_remarks') && $this->input('admin_remarks') === '') {
            $this->merge(['admin_remarks' => null]);
        }
    }
}
