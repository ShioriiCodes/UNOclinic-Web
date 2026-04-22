@extends('layouts.uno')
@section('title', 'Process Request')
@section('eyebrow', 'Administrator')

@section('content')
    @include('service-requests._page_edit', ['area' => 'admin'])
@endsection
