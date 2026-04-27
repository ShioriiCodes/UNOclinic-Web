@extends('layouts.uno')
@section('title', 'Referrals')
@section('eyebrow', 'Administrator')

@section('content')
    @include('referrals._page_index', ['area' => 'admin'])
@endsection
