<?php

namespace App\Http\Requests;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Validate edits to an existing user account.
 *
 *   - Password is optional here; it is only updated when the admin
 *     explicitly types a new one (with confirmation).
 *   - Admins cannot demote themselves from the admin role or
 *     deactivate their own account — doing so via this form would
 *     lock them out of the only path that can reverse it.
 */
class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return optional($this->user())->isAdmin() === true;
    }

    public function rules(): array
    {
        $target = $this->route('user');
        $targetId = $target instanceof User ? $target->id : null;

        return [
            'name'           => ['required', 'string', 'max:120'],
            'email'          => [
                'required', 'string', 'email', 'max:180',
                Rule::unique('users', 'email')->ignore($targetId),
            ],
            'contact_number' => ['nullable', 'string', 'max:40'],
            'role_id'        => ['required', 'integer', Rule::in($this->allowedRoleIds())],
            'status'         => ['required', 'string', Rule::in(User::STATUSES)],
            'password'       => ['nullable', 'confirmed', Password::min(8)],
        ];
    }

    public function attributes(): array
    {
        return [
            'role_id'        => 'role',
            'contact_number' => 'contact number',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            $actor  = $this->user();
            $target = $this->route('user');
            if (! $actor || ! $target instanceof User || $actor->id !== $target->id) {
                return;
            }

            // Self-lockout guards: admins editing themselves can't walk
            // away from admin powers or deactivate their session.
            $adminRoleId = Role::where('name', Role::ADMIN)->value('id');
            if ($adminRoleId && (int) $this->input('role_id') !== (int) $adminRoleId) {
                $v->errors()->add('role_id', 'You cannot change your own role.');
            }
            if ($this->input('status') !== User::STATUS_ACTIVE) {
                $v->errors()->add('status', 'You cannot deactivate your own account.');
            }
        });
    }

    protected function allowedRoleIds(): array
    {
        return Role::query()->pluck('id')->all();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name'           => trim((string) $this->input('name')),
            'email'          => strtolower(trim((string) $this->input('email'))),
            'contact_number' => $this->input('contact_number') !== null
                ? trim((string) $this->input('contact_number')) ?: null
                : null,
        ]);
    }
}
