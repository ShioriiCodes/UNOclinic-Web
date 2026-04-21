@extends('layouts.uno')
@section('title', 'My Visits')
@section('content')
    @include('partials.module-placeholder', [
        'heading'     => 'My Visits',
        'description' => 'Your Visit records.',
        'actions'     => [],
        'emptyState'  => 'You do not have any Visits yet.',
    ])
@endsection
