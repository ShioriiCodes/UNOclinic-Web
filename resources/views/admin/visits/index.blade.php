@extends('layouts.uno')
@section('title', 'Visits')
@section('content')
    @include('partials.module-placeholder', [
        'heading'     => 'Visits',
        'description' => 'Manage Visits.',
        'actions'     => [['label' => '+ New Visit', 'href' => route('admin.visits.create'), 'style' => 'primary']],
    ])
@endsection
