@extends('layouts.uno')
@section('title', 'Request details')
@section('eyebrow', 'Client')

@section('content')
    @php $r = $serviceRequest; @endphp

    <div class="page-header">
        <div>
            <a href="{{ route('client.requests.index') }}" class="page-header__back">&larr; My requests</a>
            <h1>Request #{{ $r->id }}</h1>
            <p class="sub">Status of your request and any remarks from the clinic.</p>
        </div>
        <div class="page-header__actions">
            <a href="{{ route('client.requests.create') }}" class="btn btn-outline">New request</a>
        </div>
    </div>

    @include('service-requests._details', [
        'serviceRequest' => $r,
        'clientView'     => true,
        'area'           => 'client',
    ])
@endsection
