@extends('layouts.uno')
@section('title', 'Receive stock')
@section('content')
    @include('inventory.items._page_receive', [
        'area' => 'admin',
        'item' => $item,
    ])
@endsection
