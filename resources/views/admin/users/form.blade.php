@extends('layouts.uno')
@section('title', $mode === 'edit' ? 'Edit user' : ($preset === 'staff' ? 'New staff account' : 'New user'))
@section('content')

@php
    /** @var \App\Models\User $user */
    $isEdit     = $mode === 'edit';
    $action     = $isEdit ? route('admin.users.update', $user) : route('admin.users.store');
    $pageTitle  = $isEdit
                    ? 'Edit user'
                    : ($preset === 'staff' ? 'Create staff account' : 'Create user');
    $pageSub    = $isEdit
                    ? 'Update account details, role, or status. Leave password blank to keep it unchanged.'
                    : ($preset === 'staff'
                        ? 'Provision a new clinic staff account. Staff can record visits, certificates, referrals, and inventory.'
                        : 'Create a new system account. Role and status determine access.');

    $selectedRoleId = old('role_id', $user->role_id);
    $selectedStatus = old('status', $user->status ?: \App\Models\User::STATUS_ACTIVE);
    $roleLocked = (! $isEdit && $preset === 'staff');
    $staffRoleId = optional(($roles ?? collect())->firstWhere('name', \App\Models\Role::STAFF))->id;
@endphp

<div class="page-header">
    <div>
        <a href="{{ route('admin.users.index') }}" class="page-header__back">&larr; Users</a>
        <h1>{{ $pageTitle }}</h1>
        <p class="sub">{{ $pageSub }}</p>
    </div>
</div>

@if ($errors->any())
    <div class="flash flash--error" role="alert">
        <strong>Please fix the following:</strong>
        <ul class="flash__list">
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ $action }}" class="card form-card inv-form" novalidate>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    {{-- SECTION 1 — Basic account info --}}
    <section class="form-section">
        <h2 class="form-section__title">Basic account information</h2>

        <div class="form-row">
            <div class="form-group">
                <label for="name">Full name <span class="req">*</span></label>
                <input type="text" id="name" name="name" class="form-control"
                       value="{{ old('name', $user->name) }}" required maxlength="120" autocomplete="name">
                @error('name') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div class="form-group">
                <label for="email">Email address <span class="req">*</span></label>
                <input type="email" id="email" name="email" class="form-control"
                       value="{{ old('email', $user->email) }}" required maxlength="180" autocomplete="email">
                @error('email') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div class="form-group">
                <label for="contact_number">Contact number</label>
                <input type="text" id="contact_number" name="contact_number" class="form-control"
                       value="{{ old('contact_number', $user->contact_number) }}" maxlength="40" autocomplete="tel">
                <p class="form-help">Optional. Used by clinic staff for coordination.</p>
                @error('contact_number') <p class="form-error">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    {{-- SECTION 2 — Access / Role --}}
    <section class="form-section">
        <h2 class="form-section__title">Access &amp; role</h2>

        <div class="form-row">
            <div class="form-group">
                <label for="role_id">Role <span class="req">*</span></label>
                @if ($roleLocked && $staffRoleId)
                    <input type="hidden" name="role_id" value="{{ $staffRoleId }}">
                    <input type="text" class="form-control inv-readonly" value="Staff" readonly>
                    <p class="form-help">This form is preset for clinic staff accounts.</p>
                @else
                    <select id="role_id" name="role_id" class="form-control" required>
                        <option value="">— Select role —</option>
                        @foreach ($roles as $r)
                            <option value="{{ $r->id }}" @selected((int) $selectedRoleId === (int) $r->id)>
                                {{ ucfirst($r->name) }}
                            </option>
                        @endforeach
                    </select>
                    <p class="form-help">Admin has full access; staff can run the clinic; clients only see their own records.</p>
                @endif
                @error('role_id') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div class="form-group">
                <label for="status">Status <span class="req">*</span></label>
                <select id="status" name="status" class="form-control" required>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected($selectedStatus === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <p class="form-help">Only <strong>active</strong> users can sign in.</p>
                @error('status') <p class="form-error">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    {{-- SECTION 3 — Security --}}
    <section class="form-section">
        <h2 class="form-section__title">Security</h2>

        <div class="form-row">
            <div class="form-group">
                <label for="password">
                    Password
                    @if (! $isEdit) <span class="req">*</span> @endif
                </label>
                <input type="password" id="password" name="password" class="form-control"
                       autocomplete="new-password" {{ $isEdit ? '' : 'required' }}>
                @if ($isEdit)
                    <p class="form-help">Leave blank to keep the existing password.</p>
                @else
                    <p class="form-help">Minimum 8 characters.</p>
                @endif
                @error('password') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div class="form-group">
                <label for="password_confirmation">
                    Confirm password
                    @if (! $isEdit) <span class="req">*</span> @endif
                </label>
                <input type="password" id="password_confirmation" name="password_confirmation"
                       class="form-control" autocomplete="new-password" {{ $isEdit ? '' : 'required' }}>
            </div>
        </div>
    </section>

    <div class="form-actions">
        <a href="{{ $isEdit ? route('admin.users.show', $user) : route('admin.users.index') }}"
           class="btn btn-outline">Cancel</a>
        <button type="submit" class="btn btn-primary">
            {{ $isEdit ? 'Save changes' : ($preset === 'staff' ? 'Create staff account' : 'Create user') }}
        </button>
    </div>
</form>

@endsection
