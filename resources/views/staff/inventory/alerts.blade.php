@extends('layouts.uno')
@section('title', 'Inventory alerts')
@section('content')
    @include('inventory._page_alerts', [
        'area'       => 'staff',
        'kind'       => $kind,
        'lowStock'   => $lowStock,
        'nearExpiry' => $nearExpiry,
        'expired'    => $expired,
        'counts'     => $counts,
    ])
@endsection
