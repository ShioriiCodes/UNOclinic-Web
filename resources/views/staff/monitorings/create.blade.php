@extends('layouts.uno')
@section('title', 'New monitoring entry')
@section('eyebrow', 'Clinic staff')

@section('content')
    @include('monitorings._page_create', ['area' => 'staff'])
@endsection
