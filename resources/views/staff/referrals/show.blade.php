@extends('layouts.uno')
@section('title', 'Referral Details')
@section('content')
    <div class="card">
        <div class="card-header">
            <h2>Referral #{{ $id }}</h2>
            <a class="btn btn-outline" href="{{ route('staff.referrals.index') }}">Back</a>
        </div>
        <p>Referral detail view - wire this to the Referral model when the module is implemented.</p>
    </div>
@endsection
