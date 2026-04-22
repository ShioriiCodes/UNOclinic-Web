@extends('layouts.uno')
@section('title', 'Health Certificate')
@section('eyebrow', 'Staff')

@section('content')
    @include('certificates._page_show', ['area' => 'staff'])
@endsection
