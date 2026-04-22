@extends('layouts.uno')
@section('title', 'Edit monitoring entry')
@section('eyebrow', 'Administrator')

@section('content')
    @include('monitorings._page_edit', ['area' => 'admin'])
@endsection
