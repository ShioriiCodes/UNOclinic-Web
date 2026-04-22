@extends('layouts.uno')
@section('title', 'Referrals')
@section('eyebrow', 'Staff')

@section('content')
    @include('referrals._page_index', ['area' => 'staff'])
@endsection
