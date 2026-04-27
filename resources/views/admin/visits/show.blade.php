@extends('layouts.uno')
@section('title', 'Visit details')
@section('eyebrow', 'Clinic visit')

@section('content')
    @include('visits._page_show', ['area' => 'admin'])
@endsection
