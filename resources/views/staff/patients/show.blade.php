@extends('layouts.uno')
@section('title', $patient->full_name)
@section('eyebrow', 'Patient record')

@section('content')
    @include('patients._page_show', ['area' => 'staff', 'canDelete' => false])
@endsection
