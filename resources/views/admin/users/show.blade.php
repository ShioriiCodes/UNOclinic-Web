@extends('layouts.uno')
@section('title', 'User details')
@section('content')

@php
    /** @var \App\Models\User $user */
    $isSelf    = auth()->id() === $user->id;
    $roleName  = optional($user->role)->name;
    $canToggle = ! $isSelf && ! $user->isArchived();
    $toggleLabel = $user->isActive() ? 'Suspend account' : 'Activate account';
@endphp

<div class="page-header">
    <div>
        <a href="{{ route('admin.users.index') }}" class="page-header__back">&larr; Users</a>
        <h1>{{ $user->name }}</h1>
        <p class="sub">
            <span class="role-badge role-badge--{{ $roleName ?: 'none' }}">
                {{ $roleName ? ucfirst($roleName) : 'No role' }}
            </span>
            <span class="status-pill status-pill--{{ $user->status }}">{{ $user->status_label }}</span>
            @if ($isSelf) <span class="role-badge role-badge--you">You</span> @endif
        </p>
    </div>
    <div class="page-header__actions">
        <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-primary">Edit</a>
        <form method="POST" action="{{ route('admin.users.send-reset-link', $user) }}" class="inline-form">
            @csrf
            <button type="submit" class="btn btn-outline"
                    onclick="return confirm('Send a password reset link to this user?');">
                Send reset link
            </button>
        </form>
        @if ($canToggle)
            <form method="POST" action="{{ route('admin.users.toggle-status', $user) }}" class="inline-form">
                @csrf
                <button type="submit" class="btn btn-outline"
                        onclick="return confirm('Change this account status?');">
                    {{ $toggleLabel }}
                </button>
            </form>
        @endif
    </div>
</div>

@if (session('status'))
    <div class="flash flash--success" role="status">{{ session('status') }}</div>
@endif
@if (session('error'))
    <div class="flash flash--error" role="alert">{{ session('error') }}</div>
@endif
@if ($errors->any())
    <div class="flash flash--error" role="alert">
        <strong>Could not update linkage:</strong>
        <ul class="flash__list">
            @foreach ($errors->all() as $err)<li>{{ $err }}</li>@endforeach
        </ul>
    </div>
@endif

<div class="inv-grid">
    {{-- Account summary --}}
    <section class="card inv-panel">
        <header class="inv-panel__head"><h2>Account</h2></header>
        <dl class="details-list">
            <div class="details-list__row">
                <dt>Name</dt><dd>{{ $user->name }}</dd>
            </div>
            <div class="details-list__row">
                <dt>Email</dt><dd>{{ $user->email }}</dd>
            </div>
            <div class="details-list__row">
                <dt>Contact</dt><dd>{{ $user->contact_number ?: '—' }}</dd>
            </div>
            <div class="details-list__row">
                <dt>Role</dt>
                <dd>
                    <span class="role-badge role-badge--{{ $roleName ?: 'none' }}">
                        {{ $roleName ? ucfirst($roleName) : 'No role' }}
                    </span>
                    @if ($user->role?->description)
                        <div class="details-list__note">{{ $user->role->description }}</div>
                    @endif
                </dd>
            </div>
            <div class="details-list__row">
                <dt>Status</dt>
                <dd>
                    <span class="status-pill status-pill--{{ $user->status }}">{{ $user->status_label }}</span>
                    @if (! $user->isActive())
                        <div class="details-list__note">Non-active accounts cannot sign in.</div>
                    @endif
                </dd>
            </div>
            <div class="details-list__row">
                <dt>Created</dt>
                <dd>
                    {{ $user->created_at?->format('M j, Y g:i A') }}
                    @if ($user->creator)
                        <div class="details-list__note">by {{ $user->creator->name }}</div>
                    @endif
                </dd>
            </div>
            <div class="details-list__row">
                <dt>Last updated</dt>
                <dd>{{ $user->updated_at?->format('M j, Y g:i A') ?? '—' }}</dd>
            </div>
        </dl>
    </section>

    {{-- Patient linkage (clients only) --}}
    @if ($user->isClient())
        <section class="card inv-panel">
            <header class="inv-panel__head">
                <h2>Linked patient record</h2>
                @if ($user->patient)
                    <span class="alert-badge alert-badge--near">Linked</span>
                @else
                    <span class="alert-badge">Not linked</span>
                @endif
            </header>

            @if ($user->patient)
                <dl class="details-list">
                    <div class="details-list__row">
                        <dt>Patient</dt>
                        <dd>
                            <a href="{{ route('admin.patients.show', $user->patient) }}">
                                {{ $user->patient->first_name }} {{ $user->patient->last_name }}
                            </a>
                        </dd>
                    </div>
                    <div class="details-list__row">
                        <dt>Patient type</dt>
                        <dd>{{ ucfirst((string) $user->patient->patient_type) }}</dd>
                    </div>
                    @if ($user->patient->student_or_employee_id)
                        <div class="details-list__row">
                            <dt>ID number</dt>
                            <dd>{{ $user->patient->student_or_employee_id }}</dd>
                        </div>
                    @endif
                </dl>
            @endif

            <form method="POST" action="{{ route('admin.users.link-patient', $user) }}" class="inv-form">
                @csrf
                <div class="form-row">
                    <div class="form-group">
                        <label for="patient_id">{{ $user->patient ? 'Change / unlink' : 'Link to patient record' }}</label>
                        <select name="patient_id" id="patient_id" class="form-control">
                            <option value="">— {{ $user->patient ? 'Unlink (none)' : 'Not linked' }} —</option>
                            @foreach ($linkablePatients as $p)
                                <option value="{{ $p->id }}"
                                    @selected($user->patient && $user->patient->id === $p->id)>
                                    {{ $p->last_name }}, {{ $p->first_name }}
                                    @if ($p->student_or_employee_id) — {{ $p->student_or_employee_id }} @endif
                                    ({{ ucfirst((string) $p->patient_type) }})
                                </option>
                            @endforeach
                        </select>
                        <p class="form-help">Only unlinked patients (plus the current link) are shown.</p>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Save linkage</button>
                </div>
            </form>
        </section>
    @endif
</div>

@endsection
