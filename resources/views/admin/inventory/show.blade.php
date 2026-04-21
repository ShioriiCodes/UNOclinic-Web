@extends('layouts.uno')
@section('title', 'Inventory Item Details')
@section('content')
    <div class="card">
        <div class="card-header">
            <h2>Inventory Item #{{ $id }}</h2>
            <a class="btn btn-outline" href="{{ route('admin.inventory.index') }}">Back</a>
        </div>
        <p>Inventory Item detail view - wire this to the Inventory Item model when the module is implemented.</p>
    </div>
@endsection
