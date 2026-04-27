@extends('layouts.uno')
@section('title', 'Add patient')
@section('eyebrow', 'Staff')

@section('content')
    @include('patients._page_create', ['area' => 'staff'])
@endsection
