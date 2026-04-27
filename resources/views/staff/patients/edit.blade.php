@extends('layouts.uno')
@section('title', 'Edit patient')
@section('eyebrow', 'Staff')

@section('content')
    @include('patients._page_edit', ['area' => 'staff'])
@endsection
