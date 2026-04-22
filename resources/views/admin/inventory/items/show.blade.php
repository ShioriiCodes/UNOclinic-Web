@extends('layouts.uno')
@section('title', $item->item_name)
@section('content')
    @include('inventory.items._page_show', [
        'area'               => 'admin',
        'item'               => $item,
        'batches'            => $batches,
        'recentTransactions' => $recentTransactions,
    ])
@endsection
