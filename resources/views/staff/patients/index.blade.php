@extends('layouts.uno')
@section('title', 'Patients')
@section('content')
    @include('partials.module-placeholder', [
        'heading'     => 'Patients',
        'description' => 'Manage Patients.',
        'actions'     => [['label' => '+ New Patient', 'href' => route('staff.patients.create'), 'style' => 'primary']],
    ])
@endsection
