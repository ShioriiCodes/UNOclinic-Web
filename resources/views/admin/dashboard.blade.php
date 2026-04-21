@extends('layouts.uno')

@section('title', 'Admin Dashboard')

@section('content')
    <div class="card">
        <h1>Welcome back, {{ auth()->user()->name }}</h1>
        <p>You are signed in as an <strong>Administrator</strong>. You have full access to the UNOclinic system.</p>
    </div>

    <div class="row">
        <div class="col-4">
            <div class="card stat">
                <span class="label">Patients</span>
                <span class="value">0</span>
                <span class="trend">Total records</span>
            </div>
        </div>
        <div class="col-4">
            <div class="card stat">
                <span class="label">Visits this month</span>
                <span class="value">0</span>
                <span class="trend">Updated live</span>
            </div>
        </div>
        <div class="col-4">
            <div class="card stat">
                <span class="label">Pending certificates</span>
                <span class="value">0</span>
                <span class="trend">Awaiting approval</span>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>Quick actions</h2>
        </div>
        <div class="flex gap-1">
            <a class="btn btn-primary" href="{{ route('admin.patients.create') }}">+ New Patient</a>
            <a class="btn btn-accent"  href="{{ route('admin.visits.create') }}">+ New Visit</a>
            <a class="btn btn-outline" href="{{ route('admin.inventory.index') }}">Manage Inventory</a>
        </div>
    </div>
@endsection
