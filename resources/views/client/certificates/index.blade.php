@extends('layouts.uno')
@section('title', 'My Health Certificates')
@section('eyebrow', 'Client')

@section('content')
    @php
        $f = $filters ?? [];
        $status = $f['status'] ?? '';
        $type   = $f['type'] ?? '';
        $hasFilters = $status !== '' || $type !== '';
    @endphp

    <div class="page-header">
        <div>
            <h1>My Health Certificates</h1>
            <p class="sub">Track the status of clearances and certificates issued by the clinic.</p>
        </div>
        <div class="page-header__actions">
            <a href="{{ route('client.my-record') }}" class="btn btn-outline">View my record</a>
        </div>
    </div>

    @unless ($patient)
        <div class="empty-state" role="status">
            <div class="empty-state__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                    <polyline points="14 2 14 8 20 8"/>
                </svg>
            </div>
            <h2>No patient record linked yet</h2>
            <p>
                No patient record is currently linked to your account, so we can't show your certificate history.
                Please visit the clinic or contact the administrator to have your record linked.
            </p>
            <a href="{{ route('client.dashboard') }}" class="btn btn-primary">Back to dashboard</a>
        </div>
    @else
        <form class="filter-bar filter-bar--inventory"
              method="GET"
              action="{{ route('client.certificates.index') }}"
              aria-label="Filter my certificates">
            <div class="filter-bar__select">
                <label for="c-status" class="sr-only">Status</label>
                <select id="c-status" name="status" class="form-control">
                    <option value="">All statuses</option>
                    @foreach (\App\Models\HealthCertificate::STATUSES as $s)
                        <option value="{{ $s }}" @selected($status === $s)>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-bar__select">
                <label for="c-type" class="sr-only">Certificate type</label>
                <select id="c-type" name="type" class="form-control">
                    <option value="">All types</option>
                    @foreach (\App\Models\HealthCertificate::TYPE_LABELS as $v => $label)
                        <option value="{{ $v }}" @selected($type === $v)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-bar__actions">
                <button type="submit" class="btn btn-primary">Apply</button>
                @if ($hasFilters)
                    <a href="{{ route('client.certificates.index') }}" class="btn btn-outline">Clear</a>
                @endif
            </div>
        </form>

        @if ($certificates->isEmpty())
            <div class="empty-state" role="status">
                <div class="empty-state__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                    </svg>
                </div>
                <h2>No certificates on record</h2>
                <p>Any Health Clearance or other certificate issued to you will appear here once the clinic creates it.</p>
            </div>
        @else
            <div class="table-card card">
                <div class="table-scroll">
                    <table class="uno-table certificates-table" aria-label="My health certificates">
                        <thead>
                            <tr>
                                <th scope="col">Requested</th>
                                <th scope="col">Type</th>
                                <th scope="col">Status</th>
                                <th scope="col">Approved by</th>
                                <th scope="col" class="col-actions" aria-label="Actions"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($certificates as $cert)
                                <tr>
                                    <td>
                                        <div class="visit-date">
                                            <span class="visit-date__main">{{ $cert->created_at?->format('M j, Y') }}</span>
                                            <span class="visit-date__sub">{{ $cert->created_at?->format('g:i A') }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="cert-type-pill cert-type-pill--{{ $cert->certificate_type }}">
                                            {{ $cert->type_label }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-pill status-pill--{{ $cert->status }}">{{ $cert->status_label }}</span>
                                    </td>
                                    <td>{{ optional($cert->approver)->name ?? '—' }}</td>
                                    <td class="col-actions">
                                        <div class="table-actions">
                                            <a href="{{ route('client.certificates.show', $cert) }}" class="btn btn-outline btn-sm" aria-label="View certificate">View</a>
                                            @if ($cert->status === \App\Models\HealthCertificate::STATUS_RELEASED && $cert->is_downloadable)
                                                <a href="{{ route('client.certificates.download', $cert) }}"
                                                   class="btn btn-primary btn-sm"
                                                   target="_blank" rel="noopener"
                                                   aria-label="Download certificate">Download</a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if (method_exists($certificates, 'links'))
                    <div class="table-card__footer">
                        {{ $certificates->links() }}
                    </div>
                @endif
            </div>
        @endif
    @endunless
@endsection
