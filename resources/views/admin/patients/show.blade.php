@extends('layouts.uno')
@section('title', 'Patient Details')
@section('content')
    <div class="card">
        <div class="card-header">
            <h2>Patient #{{ $id }}</h2>
            <a class="btn btn-outline" href="{{ route('admin.patients.index') }}">Back</a>
        </div>
        <p>Patient detail view - wire this to the Patient model when the module is implemented.</p>
    </div>
@endsection
