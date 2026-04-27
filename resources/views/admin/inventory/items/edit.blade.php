@extends('layouts.uno')
@section('title', 'Edit item')
@section('content')
    @include('inventory.items._page_form', [
        'area'       => 'admin',
        'item'       => $item,
        'categories' => $categories,
        'mode'       => 'edit',
    ])
@endsection
