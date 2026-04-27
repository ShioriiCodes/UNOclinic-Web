@extends('layouts.uno')
@section('title', 'My Health Record')
@section('eyebrow', 'Client')

@section('content')
    <div class="page-header">
        <div>
            <h1>My Health Record</h1>
            <p class="sub">A read-only summary of your linked clinic record.</p>
        </div>
        <div class="page-header__actions">
            <a href="{{ route('client.profile') }}" class="btn btn-outline">My profile</a>
        </div>
    </div>

    @if ($patient)
        @include('patients._profile', [
            'patient'  => $patient,
            'readOnly' => true,
        ])

        {{-- Read-only view of the Student Health Record sub-sections.
             `$area = client` has no matching section routes, so the
             "Add …" and "Remove" controls are never rendered. --}}
        @include('patients._sections', [
            'patient'           => $patient,
            'area'              => 'client',
            'readOnly'          => true,
            'recentMonitorings' => $recentMonitorings ?? collect(),
            'medicalConditions' => collect(),
        ])

        <div class="client-record-footnote alert alert-info" role="note">
            This record is maintained by the clinic. If something is incorrect,
            please <a href="{{ route('profile.edit') }}">update your contact info</a>
            or visit the clinic in person.
        </div>
    @else
        <div class="empty-state" role="status">
            <div class="empty-state__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 14v7H5v-7"></path>
                    <path d="M12 3v12"></path>
                    <path d="m8 7 4-4 4 4"></path>
                </svg>
            </div>
            <h2>No patient record linked yet</h2>
            <p>
                No patient record is currently linked to your account.
                Please visit the clinic or contact the administrator to have your record linked.
            </p>
            <a href="{{ route('client.dashboard') }}" class="btn btn-primary">Back to dashboard</a>
        </div>
    @endif
@endsection
