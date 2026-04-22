@extends('layouts.uno')
@section('title', 'Clinic Visits')
@section('eyebrow', 'Clinic staff')

@section('content')
    @include('visits._page_index', ['area' => 'staff'])
@endsection
