@extends('layouts.uno')

@section('title', 'Staff Dashboard')

@section('content')
    <div class="card">
        <h1>Welcome, {{ auth()->user()->name }}</h1>
        <p>You are signed in as <strong>Clinic Staff</strong>. Manage day-to-day clinic activity below.</p>
    </div>

    <div class="row">
        <div class="col-6">
            <div class="card stat">
                <span class="label">Today's visits</span>
                <span class="value">0</span>
                <span class="trend">Check in patients</span>
            </div>
        </div>
        <div class="col-6">
            <div class="card stat">
                <span class="label">Pending certificates</span>
                <span class="value">0</span>
                <span class="trend">Awaiting admin approval</span>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2>Quick actions</h2></div>
        <div class="flex gap-1">
            <a class="btn btn-primary" href="{{ route('staff.patients.create') }}">+ New Patient</a>
            <a class="btn btn-accent"  href="{{ route('staff.visits.create') }}">+ New Visit</a>
            <a class="btn btn-outline" href="{{ route('staff.certificates.index') }}">View Certificates</a>
        </div>
    </div>
@endsection
