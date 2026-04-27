@extends('layouts.uno')
@section('title', 'Referral')
@section('eyebrow', 'Administrator')

@section('content')
    @include('referrals._page_show', ['area' => 'admin'])
@endsection
