@extends('layouts.uno')
@section('title', 'Edit Referral')
@section('eyebrow', 'Staff')

@section('content')
    @include('referrals._page_edit', ['area' => 'staff'])
@endsection
