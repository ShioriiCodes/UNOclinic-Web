@extends('layouts.uno')
@section('title', 'My Certificates')
@section('content')
    @include('partials.module-placeholder', [
        'heading'     => 'My Certificates',
        'description' => 'Your Certificate records.',
        'actions'     => [],
        'emptyState'  => 'You do not have any Certificates yet.',
    ])
@endsection
