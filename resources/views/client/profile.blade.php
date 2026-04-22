@extends('layouts.uno')
@section('title', 'My Profile')
@section('eyebrow', 'Client')

@section('content')
    <div class="page-header">
        <div>
            <h1>My Profile</h1>
            <p class="sub">Your account details and linked patient information.</p>
        </div>
        <div class="page-header__actions">
            <a href="{{ route('profile.edit') }}" class="btn btn-primary">Edit account info</a>
            <a href="{{ route('client.health-record') }}" class="btn btn-outline">My health record</a>
        </div>
    </div>

    <div class="inv-grid">
        <section class="card inv-panel">
            <header class="inv-panel__head">
                <h2>Account</h2>
            </header>
            <dl class="details-list">
                <div class="details-list__row">
                    <dt>Full name</dt>
                    <dd>{{ $user->name }}</dd>
                </div>
                <div class="details-list__row">
                    <dt>Email</dt>
                    <dd>{{ $user->email }}</dd>
                </div>
                <div class="details-list__row">
                    <dt>Contact number</dt>
                    <dd>{{ $user->contact_number ?: '—' }}</dd>
                </div>
                <div class="details-list__row">
                    <dt>Role</dt>
                    <dd><span class="role-badge role-badge--client">Client</span></dd>
                </div>
                <div class="details-list__row">
                    <dt>Linked patient</dt>
                    <dd>
                        @if ($patient)
                            <span class="status-pill status-pill--active">Linked</span>
                        @else
                            <span class="status-pill status-pill--archived">Not linked</span>
                        @endif
                    </dd>
                </div>
            </dl>
        </section>

        <section class="card inv-panel">
            <header class="inv-panel__head">
                <h2>Patient basics</h2>
            </header>
            @if ($patient)
                <dl class="details-list">
                    <div class="details-list__row">
                        <dt>Name</dt>
                        <dd>{{ $patient->full_name ?: '—' }}</dd>
                    </div>
                    <div class="details-list__row">
                        <dt>Sex</dt>
                        <dd>{{ $patient->sex ? ucfirst($patient->sex) : '—' }}</dd>
                    </div>
                    <div class="details-list__row">
                        <dt>Birth date / age</dt>
                        <dd>
                            {{ $patient->birth_date?->format('M j, Y') ?: '—' }}
                            @if ($patient->age)
                                <span class="text-secondary">({{ $patient->age }} years old)</span>
                            @endif
                        </dd>
                    </div>
                    <div class="details-list__row">
                        <dt>Program / Department</dt>
                        <dd>{{ $patient->department_or_course ?: '—' }}</dd>
                    </div>
                    <div class="details-list__row">
                        <dt>Address</dt>
                        <dd>{{ $patient->display_present_address ?: $patient->display_home_address ?: '—' }}</dd>
                    </div>
                </dl>
            @else
                <div class="empty-state" role="status">
                    <h3>No patient record linked</h3>
                    <p>No patient record is currently linked to your account. Please contact the clinic administrator.</p>
                </div>
            @endif
        </section>
    </div>
@endsection

