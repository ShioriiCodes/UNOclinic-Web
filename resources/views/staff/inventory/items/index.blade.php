@extends('layouts.uno')
@section('title', 'Inventory items')
@section('content')
    @include('inventory.items._page_index', [
        'area'       => 'staff',
        'items'      => $items,
        'filters'    => $filters,
        'categories' => $categories,
    ])
@endsection
