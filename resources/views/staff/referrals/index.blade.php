@extends('layouts.uno')
@section('title', 'Referrals')
@section('content')
    @include('partials.module-placeholder', [
        'heading'     => 'Referrals',
        'description' => 'Manage Referrals.',
        'actions'     => [['label' => '+ New Referral', 'href' => route('staff.referrals.create'), 'style' => 'primary']],
    ])
@endsection
