@extends('layouts.uno')
@section('title', 'Certificate Details')
@section('content')
    <div class="card">
        <div class="card-header">
            <h2>Certificate #{{ $id }}</h2>
            <a class="btn btn-outline" href="{{ route('client.certificates.index') }}">Back</a>
        </div>
        <p>Certificate detail view - wire this to the Certificate model when the module is implemented.</p>
    </div>
@endsection
