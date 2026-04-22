@extends('layouts.uno')
@section('title', 'New Referral')
@section('eyebrow', 'Staff')

@section('content')
    @include('referrals._page_create', ['area' => 'staff'])
@endsection
