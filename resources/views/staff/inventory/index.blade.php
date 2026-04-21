@extends('layouts.uno')
@section('title', 'Inventory')
@section('content')
    @include('partials.module-placeholder', [
        'heading'     => 'Inventory',
        'description' => 'Manage Inventory.',
        'actions'     => [['label' => '+ New Inventory Item', 'href' => route('staff.inventory.create'), 'style' => 'primary']],
    ])
@endsection
