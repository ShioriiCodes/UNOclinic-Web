@extends('layouts.uno')
@section('title', 'New inventory item')
@section('content')
    @include('inventory.items._page_form', [
        'area'       => 'staff',
        'item'       => $item,
        'categories' => $categories,
        'mode'       => 'create',
    ])
@endsection
