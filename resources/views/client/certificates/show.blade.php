@extends('layouts.uno')
@section('title', 'My Health Certificate')
@section('eyebrow', 'Client')

@section('content')
    @php
        $canDownload = $certificate->status === \App\Models\HealthCertificate::STATUS_RELEASED
            && $certificate->is_downloadable;
    @endphp

    <div class="page-header">
        <div>
            <a href="{{ route('client.certificates.index') }}" class="page-header__back">&larr; My certificates</a>
            <h1>Certificate #{{ $certificate->id }}</h1>
            <p class="sub">{{ $certificate->type_label }} — status: <strong>{{ $certificate->status_label }}</strong>.</p>
        </div>
        @if ($canDownload)
            <div class="page-header__actions">
                <a href="{{ route('client.certificates.download', $certificate) }}"
                   class="btn btn-primary"
                   target="_blank" rel="noopener">Download certificate</a>
            </div>
        @endif
    </div>

    @include('certificates._details', [
        'certificate' => $certificate,
        'clientView'  => true,
    ])
@endsection
