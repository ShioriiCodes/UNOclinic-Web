@extends('layouts.uno')
@section('title', 'Edit Certificate')
@section('eyebrow', 'Administrator')

@section('content')
    @include('certificates._page_edit', ['area' => 'admin'])
@endsection
