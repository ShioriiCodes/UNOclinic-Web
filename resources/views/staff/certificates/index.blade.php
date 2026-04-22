@extends('layouts.uno')
@section('title', 'Health Certificates')
@section('eyebrow', 'Staff')

@section('content')
    @include('certificates._page_index', ['area' => 'staff'])
@endsection
