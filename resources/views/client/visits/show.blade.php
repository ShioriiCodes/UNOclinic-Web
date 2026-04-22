@extends('layouts.uno')
@section('title', 'Visit details')
@section('eyebrow', 'My clinic visit')

@section('content')
    <div class="page-header">
        <div>
            <a href="{{ route('client.visits.index') }}" class="page-header__back">&larr; My clinic visits</a>
            <h1 class="sr-only">Visit on {{ optional($visit->visit_date)->format('M j, Y') }}</h1>
        </div>
    </div>

    @include('visits._details', [
        'visit'      => $visit,
        'clientView' => true,
    ])

    <div class="alert alert-info" role="note" style="margin-top:1.25rem;">
        This record is maintained by the clinic. If something looks incorrect,
        please contact the clinic administrator during your next visit.
    </div>
@endsection
