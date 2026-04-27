@extends('layouts.uno')
@section('title', 'Reports')
@section('content')
    @include('reports._page_index', ['stats' => $stats, 'area' => 'admin'])
@endsection

