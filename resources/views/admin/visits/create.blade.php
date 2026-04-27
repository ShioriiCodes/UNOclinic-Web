@extends('layouts.uno')
@section('title', 'Record clinic visit')
@section('eyebrow', 'Administrator')

@section('content')
    @include('visits._page_create', ['area' => 'admin'])
@endsection
