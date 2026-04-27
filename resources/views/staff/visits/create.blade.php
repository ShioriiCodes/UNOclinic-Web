@extends('layouts.uno')
@section('title', 'Record clinic visit')
@section('eyebrow', 'Clinic staff')

@section('content')
    @include('visits._page_create', ['area' => 'staff'])
@endsection
