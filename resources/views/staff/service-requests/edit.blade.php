@extends('layouts.uno')
@section('title', 'Process Request')
@section('eyebrow', 'Staff')

@section('content')
    @include('service-requests._page_edit', ['area' => 'staff'])
@endsection
