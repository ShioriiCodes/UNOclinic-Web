@extends('layouts.uno')
@section('title', 'New Inventory Item')
@section('content')
    <div class="card">
        <div class="card-header">
            <h2>New Inventory Item</h2>
            <a class="btn btn-outline" href="{{ route('admin.inventory.index') }}">Back</a>
        </div>

        <form method="POST" action="#">
            @csrf
            <div class="form-group">
                <label for="f_title">Title</label>
                <input id="f_title" name="title" type="text" class="form-control" placeholder="Enter Inventory Item title">
            </div>
            <div class="form-group">
                <label for="f_notes">Notes</label>
                <textarea id="f_notes" name="notes" class="form-control" rows="4" placeholder="Additional details"></textarea>
            </div>
            <div class="flex gap-1">
                <button class="btn btn-primary" type="submit">Save</button>
                <a class="btn btn-outline" href="{{ route('admin.inventory.index') }}">Cancel</a>
            </div>
        </form>
    </div>
@endsection
