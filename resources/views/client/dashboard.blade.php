@extends('layouts.uno')

@section('title', 'My Dashboard')

@section('content')
    <div class="card">
        <h1>Hello, {{ auth()->user()->name }}</h1>
        <p>Welcome to UNOclinic. You can view your clinic visits and request medical certificates here.</p>
    </div>

    <div class="row">
        <div class="col-6">
            <div class="card">
                <div class="card-header"><h2>My visits</h2></div>
                <p>View your clinic visit history.</p>
                <a class="btn btn-accent" href="{{ route('client.visits.index') }}">Open</a>
            </div>
        </div>
        <div class="col-6">
            <div class="card">
                <div class="card-header"><h2>My certificates</h2></div>
                <p>Medical certificates issued to you. Certificates must be approved before they can be downloaded.</p>
                <a class="btn btn-primary" href="{{ route('client.certificates.index') }}">Open</a>
            </div>
        </div>
    </div>
@endsection
