@extends('layouts.uno')
@section('title', 'Edit clinic visit')
@section('eyebrow', 'Administrator')

@section('content')
    @include('visits._page_edit', ['area' => 'admin'])
@endsection
