@extends('layouts.uno')
@section('title', 'Edit clinic visit')
@section('eyebrow', 'Clinic staff')

@section('content')
    @include('visits._page_edit', ['area' => 'staff'])
@endsection
