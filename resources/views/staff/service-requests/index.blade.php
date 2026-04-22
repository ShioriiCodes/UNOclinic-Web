@extends('layouts.uno')
@section('title', 'Service Requests')
@section('eyebrow', 'Staff')

@section('content')
    @include('service-requests._page_index', ['area' => 'staff'])
@endsection
