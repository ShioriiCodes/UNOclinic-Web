@extends('layouts.uno')
@section('title', 'Service Request')
@section('eyebrow', 'Staff')

@section('content')
    @include('service-requests._page_show', ['area' => 'staff'])
@endsection
