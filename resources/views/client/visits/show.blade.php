@extends('layouts.uno')
@section('title', 'Visit Details')
@section('content')
    <div class="card">
        <div class="card-header">
            <h2>Visit #{{ $id }}</h2>
            <a class="btn btn-outline" href="{{ route('client.visits.index') }}">Back</a>
        </div>
        <p>Visit detail view - wire this to the Visit model when the module is implemented.</p>
    </div>
@endsection
