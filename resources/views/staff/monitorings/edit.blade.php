@extends('layouts.uno')
@section('title', 'Edit monitoring entry')
@section('eyebrow', 'Clinic staff')

@section('content')
    @include('monitorings._page_edit', ['area' => 'staff'])
@endsection
