@extends('layouts.uno')
@section('title', 'New Referral')
@section('content')
    <div class="card">
        <div class="card-header">
            <h2>New Referral</h2>
            <a class="btn btn-outline" href="{{ route('admin.referrals.index') }}">Back</a>
        </div>

        <form method="POST" action="#">
            @csrf
            <div class="form-group">
                <label for="f_title">Title</label>
                <input id="f_title" name="title" type="text" class="form-control" placeholder="Enter Referral title">
            </div>
            <div class="form-group">
                <label for="f_notes">Notes</label>
                <textarea id="f_notes" name="notes" class="form-control" rows="4" placeholder="Additional details"></textarea>
            </div>
            <div class="flex gap-1">
                <button class="btn btn-primary" type="submit">Save</button>
                <a class="btn btn-outline" href="{{ route('admin.referrals.index') }}">Cancel</a>
            </div>
        </form>
    </div>
@endsection
