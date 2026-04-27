@extends('layouts.uno')
@section('title', 'New inventory item')
@section('content')
    @include('inventory.items._page_form', [
        'area'       => 'admin',
        'item'       => $item,
        'categories' => $categories,
        'mode'       => 'create',
    ])
@endsection
