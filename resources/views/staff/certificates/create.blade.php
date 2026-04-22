@extends('layouts.uno')
@section('title', 'New Health Certificate')
@section('eyebrow', 'Staff')

@section('content')
    @include('certificates._page_create', ['area' => 'staff'])
@endsection
