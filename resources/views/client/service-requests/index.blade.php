@extends('layouts.uno')
@section('title', 'My Requests')
@section('eyebrow', 'Client')

@section('content')
    @php use App\Models\ServiceRequest; @endphp
    @php
        $f = $filters ?? [];
        $q = $f['q'] ?? '';
        $status = $f['status'] ?? '';
        $type = $f['type'] ?? '';
        $hasFilters = $q !== '' || $status !== '' || $type !== '';
    @endphp

    <div class="page-header">
        <div>
            <h1>My Requests</h1>
            <p class="sub">Request services from the clinic and track the status of each request.</p>
        </div>
        <div class="page-header__actions">
            <a href="{{ route('client.requests.create') }}" class="btn btn-primary">New request</a>
        </div>
    </div>

    {{-- Quick service cards so clients can jump straight into the right type. --}}
    <section class="service-cards" aria-label="Quick service actions">
        <a href="{{ route('client.requests.create', ['type' => ServiceRequest::TYPE_HEALTH_CLEARANCE]) }}" class="service-card service-card--primary">
            <span class="service-card__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6"/><path d="M9 14l2 2 4-4"/></svg>
            </span>
            <div class="service-card__body">
                <h3>Request Health Clearance</h3>
                <p>Ask the clinic to issue a Health Clearance (IT).</p>
            </div>
        </a>

        <a href="{{ route('client.requests.create', ['type' => ServiceRequest::TYPE_MEDICAL_CERTIFICATE]) }}" class="service-card service-card--accent">
            <span class="service-card__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M20 7H4v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2z"/><path d="M16 3v4M8 3v4M4 11h16"/></svg>
            </span>
            <div class="service-card__body">
                <h3>Request Medical Certificate</h3>
                <p>For absence, work, OJT, or other official use.</p>
            </div>
        </a>

        <a href="{{ route('client.requests.create', ['type' => ServiceRequest::TYPE_CONSULTATION]) }}" class="service-card service-card--success">
            <span class="service-card__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/><path d="M12 8v4l3 2"/></svg>
            </span>
            <div class="service-card__body">
                <h3>Request Consultation</h3>
                <p>Book a clinic visit for a health concern.</p>
            </div>
        </a>

        <a href="{{ route('client.requests.create', ['type' => ServiceRequest::TYPE_CLINIC_INQUIRY]) }}" class="service-card service-card--info">
            <span class="service-card__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H8l-5 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            </span>
            <div class="service-card__body">
                <h3>Send Inquiry</h3>
                <p>Ask the clinic a general question.</p>
            </div>
        </a>
    </section>

    @unless ($patient)
        <div class="alert alert-info" role="status" style="margin-top:1.25rem;">
            <strong>Note:</strong> your account isn't linked to a patient record yet. You can still submit requests; the clinic will link your account when processing.
        </div>
    @endunless

    <form class="filter-bar filter-bar--requests"
          method="GET"
          action="{{ route('client.requests.index') }}"
          role="search"
          aria-label="Filter my requests">
        <div class="filter-bar__search">
            <label for="rq-search" class="sr-only">Search requests</label>
            <input id="rq-search"
                   type="search"
                   name="q"
                   value="{{ $q }}"
                   class="form-control"
                   placeholder="Search subject, purpose, message">
        </div>
        <div class="filter-bar__select">
            <label for="rq-type" class="sr-only">Request type</label>
            <select id="rq-type" name="type" class="form-control">
                <option value="">All types</option>
                @foreach (ServiceRequest::TYPE_LABELS as $value => $label)
                    <option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-bar__select">
            <label for="rq-status" class="sr-only">Status</label>
            <select id="rq-status" name="status" class="form-control">
                <option value="">All statuses</option>
                @foreach (ServiceRequest::STATUS_LABELS as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-bar__actions">
            <button type="submit" class="btn btn-primary">Apply</button>
            @if ($hasFilters)
                <a href="{{ route('client.requests.index') }}" class="btn btn-outline">Clear</a>
            @endif
        </div>
    </form>

    @if ($serviceRequests->isEmpty())
        <div class="empty-state" role="status" style="margin-top:1.5rem;">
            <div class="empty-state__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15a2 2 0 0 1-2 2H8l-5 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                </svg>
            </div>
            <h2>No requests yet</h2>
            <p>Submit your first request using one of the service cards above.</p>
        </div>
    @else
        <div class="table-card card" style="margin-top:1.5rem;">
            <div class="table-scroll">
                <table class="uno-table requests-table" aria-label="My service requests">
                    <thead>
                        <tr>
                            <th scope="col">Type</th>
                            <th scope="col">Submitted</th>
                            <th scope="col">Subject / Purpose</th>
                            <th scope="col">Status</th>
                            <th scope="col">Remarks</th>
                            <th scope="col" class="col-actions" aria-label="Actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($serviceRequests as $r)
                            <tr>
                                <td><span class="req-type-pill req-type-pill--{{ $r->request_type }}">{{ $r->request_type_label }}</span></td>
                                <td>
                                    <div class="visit-date">
                                        <span class="visit-date__main">{{ $r->created_at?->format('M j, Y') }}</span>
                                        <span class="visit-date__sub">{{ $r->created_at?->format('g:i A') }}</span>
                                    </div>
                                </td>
                                <td class="col-wrap">
                                    @if ($r->subject)
                                        <strong>{{ $r->subject }}</strong><br>
                                    @endif
                                    <span class="text-secondary">{{ \Illuminate\Support\Str::limit($r->purpose ?: $r->message, 80) }}</span>
                                </td>
                                <td><span class="status-pill status-pill--{{ $r->status }}">{{ $r->status_label }}</span></td>
                                <td class="col-wrap">{{ \Illuminate\Support\Str::limit($r->admin_remarks, 60) ?: '—' }}</td>
                                <td class="col-actions">
                                    <a href="{{ route('client.requests.show', $r) }}" class="btn btn-outline btn-sm" aria-label="View request">View</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if (method_exists($serviceRequests, 'links'))
                <div class="table-card__footer">
                    {{ $serviceRequests->links() }}
                </div>
            @endif
        </div>
    @endif
@endsection
