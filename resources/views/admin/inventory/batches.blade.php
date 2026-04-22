@extends('layouts.uno')
@section('title', 'Inventory batches')
@section('content')
    @include('inventory._page_batches', [
        'area'       => 'admin',
        'batches'    => $batches,
        'filters'    => $filters,
        'categories' => $categories,
    ])
@endsection
