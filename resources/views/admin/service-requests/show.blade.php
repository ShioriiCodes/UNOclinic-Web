@extends('layouts.uno')
@section('title', 'Service Request')
@section('eyebrow', 'Administrator')

@section('content')
    @include('service-requests._page_show', ['area' => 'admin'])
@endsection
