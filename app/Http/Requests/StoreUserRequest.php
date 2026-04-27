<?php

namespace App\Http\Requests;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Validate creation of a new system account from the admin user
 * management module.
 *
 * The admin may provision admin, staff, or client accounts, but the
 * `role_id` is validated against the concrete list of assignable role
 * IDs resolved at runtime — so a staff member, should this ever be
 * reused under a staff policy, can never submit an admin role ID.
 */
class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Route is already gated by `admin` middleware, but reasserting
        // here keeps the rule intention explicit.
        return optional($this->user())->isAdmin() === true;
    }

    public function rules(): array
    {
        $allowedRoleIds = $this->allowedRoleIds();

        return [
            'name'             => ['required', 'string', 'max:120'],
            'email'            => ['required', 'string', 'email', 'max:180', 'unique:users,email'],
            'contact_number'   => ['nullable', 'string', 'max:40'],
            'role_id'          => ['required', 'integer', Rule::in($allowedRoleIds)],
            'status'           => ['required', 'string', Rule::in(User::STATUSES)],
            'password'         => ['required', 'confirmed', Password::min(8)],
        ];
    }

    public function attributes(): array
    {
        return [
            'role_id'        => 'role',
            'contact_number' => 'contact number',
        ];
    }

    /**
     * Resolve the list of role IDs the current admin may assign.
     *
     * Admin may assign any role. This helper exists as the single
     * authority for role escalation rules — any future policy change
     * (e.g. "staff can create other staff") only needs to be edited
     * here.
     */
    protected function allowedRoleIds(): array
    {
        $actor = $this->user();

        $query = Role::query();
        if (! $actor || ! $actor->isAdmin()) {
            // Defence in depth: non-admins can never provision admin accounts.
            $query->whereIn('name', [Role::STAFF, Role::CLIENT]);
        }

        return $query->pluck('id')->all();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name'           => trim((string) $this->input('name')),
            'email'          => strtolower(trim((string) $this->input('email'))),
            'contact_number' => $this->input('contact_number') !== null
                ? trim((string) $this->input('contact_number')) ?: null
                : null,
            'status'         => $this->input('status') ?: User::STATUS_ACTIVE,
        ]);
    }
}
