@extends('layouts.uno')
@section('title', 'My Clinic Visits')
@section('eyebrow', 'Client')

@section('content')
    @php
        $f = $filters ?? [];
        $status = $f['status'] ?? '';
        $date   = $f['date'] ?? '';
        $hasFilters = $status !== '' || $date !== '';
    @endphp

    <div class="page-header">
        <div>
            <h1>My Clinic Visits</h1>
            <p class="sub">Track your clinic visits and submit a concern before consultation.</p>
        </div>
        <div class="page-header__actions">
            @if ($patient)
                <a href="{{ route('client.visits.create') }}" class="btn btn-accent">+ Request visit</a>
            @endif
            <a href="{{ route('client.my-record') }}" class="btn btn-outline">View my record</a>
        </div>
    </div>

    @unless ($patient)
        {{-- No patient linked: empty state, no visits to show. --}}
        <div class="empty-state" role="status">
            <div class="empty-state__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="3"/>
                    <line x1="16" y1="2" x2="16" y2="6"/>
                    <line x1="8" y1="2" x2="8" y2="6"/>
                    <line x1="3" y1="10" x2="21" y2="10"/>
                </svg>
            </div>
            <h2>No patient record linked yet</h2>
            <p>
                No patient record is currently linked to your account, so we can't show your visits.
                Please visit the clinic or contact the administrator to have your record linked.
            </p>
            <a href="{{ route('client.dashboard') }}" class="btn btn-primary">Back to dashboard</a>
        </div>
    @else
        <form class="filter-bar filter-bar--inventory"
              method="GET"
              action="{{ route('client.visits.index') }}"
              aria-label="Filter my visits">
            <div class="filter-bar__select">
                <label for="v-status" class="sr-only">Status</label>
                <select id="v-status" name="status" class="form-control">
                    <option value="">All statuses</option>
                    @foreach (\App\Models\ClinicVisit::STATUSES as $s)
                        <option value="{{ $s }}" @selected($status === $s)>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-bar__select">
                <label for="v-date" class="sr-only">Visit date</label>
                <input id="v-date" type="date" name="date" value="{{ $date }}" class="form-control">
            </div>
            <div class="filter-bar__actions">
                <button type="submit" class="btn btn-primary">Apply</button>
                @if ($hasFilters)
                    <a href="{{ route('client.visits.index') }}" class="btn btn-outline">Clear</a>
                @endif
            </div>
        </form>

        @if ($visits->isEmpty())
            <div class="empty-state" role="status">
                <div class="empty-state__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="3"/>
                        <line x1="16" y1="2" x2="16" y2="6"/>
                        <line x1="8" y1="2" x2="8" y2="6"/>
                        <line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                </div>
                <h2>No visits on record</h2>
                <p>Your clinic visit history will appear here after your first encounter with the clinic.</p>
            </div>
        @else
            <div class="table-card card">
                <div class="table-scroll">
                    <table class="uno-table visits-table" aria-label="My clinic visits">
                        <thead>
                            <tr>
                                <th scope="col">Date &amp; time</th>
                                <th scope="col">Chief complaint</th>
                                <th scope="col">Status</th>
                                <th scope="col">Attended by</th>
                                <th scope="col" class="col-actions" aria-label="Actions"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($visits as $visit)
                                <tr>
                                    <td>
                                        <div class="visit-date">
                                            <span class="visit-date__main">{{ optional($visit->visit_date)->format('M j, Y') }}</span>
                                            <span class="visit-date__sub">{{ $visit->visit_time ? \Illuminate\Support\Carbon::parse($visit->visit_time)->format('g:i A') : '' }}</span>
                                        </div>
                                    </td>
                                    <td class="col-wrap">{{ \Illuminate\Support\Str::limit($visit->chief_complaint, 80) }}</td>
                                    <td>
                                        <span class="status-pill status-pill--{{ $visit->status }}">{{ $visit->status_label }}</span>
                                    </td>
                                    <td>{{ optional($visit->attendant)->name ?? '—' }}</td>
                                    <td class="col-actions">
                                        <a href="{{ route('client.visits.show', $visit) }}" class="btn btn-outline btn-sm" aria-label="View visit">View</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if (method_exists($visits, 'links'))
                    <div class="table-card__footer">
                        {{ $visits->links() }}
                    </div>
                @endif
            </div>
        @endif
    @endunless
@endsection
