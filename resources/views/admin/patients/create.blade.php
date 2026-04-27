@extends('layouts.uno')
@section('title', 'Add patient')
@section('eyebrow', 'Administrator')

@section('content')
    @include('patients._page_create', ['area' => 'admin'])
@endsection
