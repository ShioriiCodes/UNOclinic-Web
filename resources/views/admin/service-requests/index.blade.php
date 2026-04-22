@extends('layouts.uno')
@section('title', 'Service Requests')
@section('eyebrow', 'Administrator')

@section('content')
    @include('service-requests._page_index', ['area' => 'admin'])
@endsection
