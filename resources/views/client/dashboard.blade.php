@extends('layouts.uno')

@section('title', 'My Dashboard')
@section('eyebrow', 'Client')

@section('content')
    @include('partials.dashboard.welcome-banner', [
        'role'     => 'client',
        'user'     => auth()->user(),
        'headline' => $headline,
        'subtext'  => $subtext,
    ])

    @unless ($patient)
        <div class="alert alert-info" role="status">
            <strong>Notice:</strong> No patient record is currently linked to your account.
            Please contact the clinic administrator so your records can be connected.
        </div>
    @endunless

    {{-- KPIs --}}
    <section aria-labelledby="client-kpis">
        <div class="section-header">
            <h2 id="client-kpis">Your health overview</h2>
            <span class="sub">A quick summary of your clinic activity</span>
        </div>
        <div class="stats-grid">
            @foreach ($stats as $stat)
                @include('partials.dashboard.stat-card', $stat)
            @endforeach
        </div>
    </section>

    {{-- Quick actions --}}
    <section aria-labelledby="client-actions">
        <div class="section-header">
            <h2 id="client-actions">What would you like to do?</h2>
            <span class="sub">Shortcuts to the most common client tasks</span>
        </div>
        <div class="quick-actions">
            @foreach ($actions as $action)
                @include('partials.dashboard.action-card', $action)
            @endforeach
        </div>
    </section>

    {{-- Recent visits + request tracking --}}
    <div class="content-grid">
        <section class="table-card" aria-labelledby="client-visits">
            <header class="table-card__header">
                <h2 id="client-visits">Recent clinic visits</h2>
                <a class="sub" href="{{ route('client.visits.index') }}">View all</a>
            </header>
            <div class="table-card__body">
                <table class="uno-table" aria-describedby="client-visits">
                    <thead>
                        <tr>
                            <th scope="col">Date</th>
                            <th scope="col">Reason</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentVisits as $visit)
                            <tr>
                                <td>{{ $visit['date'] }}</td>
                                <td>{{ $visit['reason'] }}</td>
                                <td><span class="status status--{{ $visit['status'] }}">{{ ucfirst(str_replace('_', ' ', $visit['status'])) }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-secondary">No clinic visit records are currently linked to your account.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <aside class="panel-card" aria-labelledby="client-announcements">
            <header class="panel-card__header">
                <h2 id="client-announcements">Recent requests</h2>
                <a class="sub" href="{{ route('client.requests.index') }}">View all</a>
            </header>
            <ul class="activity-list" role="list">
                @forelse ($recentRequests as $item)
                    <li>
                        <span class="activity-dot activity-dot--accent" aria-hidden="true"></span>
                        <div class="activity-body">
                            <div class="activity-title">{{ $item->request_type_label }} · {{ $item->status_label }}</div>
                            <span class="activity-meta">{{ $item->created_at?->format('M j, Y g:i A') }}</span>
                        </div>
                    </li>
                @empty
                    <li>
                        <div class="activity-body">
                            <div class="activity-title">No requests submitted yet</div>
                            <span class="activity-meta">Use the quick actions above to submit your first request.</span>
                        </div>
                    </li>
                @endforelse
            </ul>
        </aside>
    </div>

    <section class="table-card" aria-labelledby="client-cert-summary">
        <header class="table-card__header">
            <h2 id="client-cert-summary">Certificate status summary</h2>
            <a class="sub" href="{{ route('client.certificates.index') }}">My certificates</a>
        </header>
        <div class="table-card__body">
            <div class="inv-summary">
                <div class="inv-card inv-card--stock">
                    <span class="inv-card__label">Released</span>
                    <span class="inv-card__value">{{ $certificateStatusSummary['released'] ?? 0 }}</span>
                </div>
                <div class="inv-card inv-card--near">
                    <span class="inv-card__label">Approved</span>
                    <span class="inv-card__value">{{ $certificateStatusSummary['approved'] ?? 0 }}</span>
                </div>
                <div class="inv-card inv-card--low">
                    <span class="inv-card__label">Pending</span>
                    <span class="inv-card__value">{{ $certificateStatusSummary['pending'] ?? 0 }}</span>
                </div>
                <div class="inv-card inv-card--expired">
                    <span class="inv-card__label">Rejected</span>
                    <span class="inv-card__value">{{ $certificateStatusSummary['rejected'] ?? 0 }}</span>
                </div>
            </div>
        </div>
    </section>
@endsection
