@extends('layouts.uno')
@section('title', 'My Referral')
@section('eyebrow', 'Client')

@section('content')
    <div class="page-header">
        <div>
            <a href="{{ route('client.referrals.index') }}" class="page-header__back">&larr; My referrals</a>
            <h1>Referral #{{ $referral->id }}</h1>
            <p class="sub">Referred to <strong>{{ $referral->referred_to }}</strong> on {{ optional($referral->referral_date)->format('M j, Y') }}.</p>
        </div>
    </div>

    @include('referrals._details', [
        'referral'   => $referral,
        'clientView' => true,
    ])
@endsection
