@extends('layouts.uno')
@section('title', 'New Referral')
@section('eyebrow', 'Administrator')

@section('content')
    @include('referrals._page_create', ['area' => 'admin'])
@endsection
