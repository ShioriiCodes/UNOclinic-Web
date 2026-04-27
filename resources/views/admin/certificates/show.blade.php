@extends('layouts.uno')
@section('title', 'Health Certificate')
@section('eyebrow', 'Administrator')

@section('content')
    @include('certificates._page_show', ['area' => 'admin'])
@endsection
