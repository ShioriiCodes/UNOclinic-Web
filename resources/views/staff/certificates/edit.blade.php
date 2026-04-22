@extends('layouts.uno')
@section('title', 'Edit Certificate')
@section('eyebrow', 'Staff')

@section('content')
    @include('certificates._page_edit', ['area' => 'staff'])
@endsection
