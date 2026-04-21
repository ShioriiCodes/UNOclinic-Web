@extends('layouts.uno')
@section('title', 'Patient Records')
@section('eyebrow', 'Staff')

@section('content')
    @include('patients._page_index', [
        'area'      => 'staff',
        'canDelete' => false,
        'canCreate' => true,
    ])
@endsection
