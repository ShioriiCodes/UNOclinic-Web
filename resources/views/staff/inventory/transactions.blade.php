@extends('layouts.uno')
@section('title', 'Inventory transactions')
@section('content')
    @include('inventory._page_transactions', [
        'area'         => 'staff',
        'transactions' => $transactions,
        'filters'      => $filters,
        'items'        => $items,
        'staff'        => $staff,
    ])
@endsection
