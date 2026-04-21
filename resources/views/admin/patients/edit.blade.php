@extends('layouts.uno')
@section('title', 'Edit patient')
@section('eyebrow', 'Administrator')

@section('content')
    @include('patients._page_edit', ['area' => 'admin'])
@endsection
