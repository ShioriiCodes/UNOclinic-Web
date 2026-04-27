@extends('layouts.uno')
@section('title', 'Health Certificates')
@section('eyebrow', 'Administrator')

@section('content')
    @include('certificates._page_index', ['area' => 'admin'])
@endsection
