@extends('layouts.uno')
@section('title', 'Patient Records')
@section('eyebrow', 'Administrator')

@section('content')
    @include('patients._page_index', [
        'area'      => 'admin',
        'canDelete' => true,
        'canCreate' => true,
    ])
@endsection
