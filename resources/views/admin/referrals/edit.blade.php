@extends('layouts.uno')
@section('title', 'Edit Referral')
@section('eyebrow', 'Administrator')

@section('content')
    @include('referrals._page_edit', ['area' => 'admin'])
@endsection
