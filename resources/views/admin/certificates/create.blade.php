@extends('layouts.uno')
@section('title', 'New Health Certificate')
@section('eyebrow', 'Administrator')

@section('content')
    @include('certificates._page_create', ['area' => 'admin'])
@endsection
