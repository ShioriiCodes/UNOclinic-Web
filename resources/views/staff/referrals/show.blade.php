@extends('layouts.uno')
@section('title', 'Referral')
@section('eyebrow', 'Staff')

@section('content')
    @include('referrals._page_show', ['area' => 'staff'])
@endsection
