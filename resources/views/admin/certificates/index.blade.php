@extends('layouts.uno')
@section('title', 'Certificates')
@section('content')
    @include('partials.module-placeholder', [
        'heading'     => 'Certificates',
        'description' => 'Manage Certificates.',
        'actions'     => [['label' => '+ New Certificate', 'href' => route('admin.certificates.create'), 'style' => 'primary']],
    ])
@endsection
