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

    {{-- Recent visits + announcements --}}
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
                        @foreach ($recentVisits as $visit)
                            <tr>
                                <td>{{ $visit['date'] }}</td>
                                <td>{{ $visit['reason'] }}</td>
                                <td><span class="status status--{{ $visit['status'] }}">{{ ucfirst($visit['status']) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <aside class="panel-card" aria-labelledby="client-announcements">
            <header class="panel-card__header">
                <h2 id="client-announcements">Announcements</h2>
                <span class="sub">{{ count($announcements) }} new</span>
            </header>
            <ul class="activity-list" role="list">
                @foreach ($announcements as $item)
                    <li>
                        <span class="activity-dot activity-dot--{{ $item['dot'] }}" aria-hidden="true"></span>
                        <div class="activity-body">
                            <div class="activity-title">{{ $item['title'] }}</div>
                            <span class="activity-meta">{{ $item['meta'] }}</span>
                        </div>
                    </li>
                @endforeach
            </ul>
        </aside>
    </div>
@endsection
