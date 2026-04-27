@extends('layouts.uno')
@section('title', 'Inventory')
@section('content')
    @include('inventory._page_dashboard', [
        'area'               => 'admin',
        'summary'            => $summary,
        'lowStockItems'      => $lowStockItems,
        'nearExpiryBatches'  => $nearExpiryBatches,
        'expiredBatches'     => $expiredBatches,
        'recentTransactions' => $recentTransactions,
    ])
@endsection
