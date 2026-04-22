@extends('layouts.uno')
@section('title', 'New monitoring entry')
@section('eyebrow', 'Administrator')

@section('content')
    @include('monitorings._page_create', ['area' => 'admin'])
@endsection
