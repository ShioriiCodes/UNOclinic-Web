@extends('layouts.uno')
@section('title', 'Clinic Visits')
@section('eyebrow', 'Administrator')

@section('content')
    @include('visits._page_index', ['area' => 'admin'])
@endsection
