@extends('layouts.uno')

@section('title', 'Staff Dashboard')
@section('eyebrow', 'Clinic Staff')

@section('content')
    @include('partials.dashboard.welcome-banner', [
        'role'     => 'staff',
        'user'     => auth()->user(),
        'headline' => $headline,
        'subtext'  => $subtext,
    ])

    {{-- KPIs --}}
    <section aria-labelledby="staff-kpis">
        <div class="section-header">
            <h2 id="staff-kpis">Your shift at a glance</h2>
            <span class="sub">Queue, follow-ups, and stock alerts</span>
        </div>
        <div class="stats-grid">
            @foreach ($stats as $stat)
                @include('partials.dashboard.stat-card', $stat)
            @endforeach
        </div>
    </section>

    {{-- Quick actions --}}
    <section aria-labelledby="staff-actions">
        <div class="section-header">
            <h2 id="staff-actions">Quick actions</h2>
            <span class="sub">Common daily tasks</span>
        </div>
        <div class="quick-actions">
            @foreach ($actions as $action)
                @include('partials.dashboard.action-card', $action)
            @endforeach
        </div>
    </section>

    {{-- Today's queue + inventory alerts --}}
    <div class="content-grid">
        <section class="table-card" aria-labelledby="staff-queue">
            <header class="table-card__header">
                <h2 id="staff-queue">Today's queue</h2>
                <a class="sub" href="{{ route('staff.visits.index') }}">All visits</a>
            </header>
            <div class="table-card__body">
                <table class="uno-table" aria-describedby="staff-queue">
                    <thead>
                        <tr>
                            <th scope="col">Time</th>
                            <th scope="col">Patient</th>
                            <th scope="col">Reason</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($todayQueue as $row)
                            <tr>
                                <td><strong>{{ $row['time'] }}</strong></td>
                                <td>{{ $row['patient'] }}</td>
                                <td>{{ $row['reason'] }}</td>
                                <td><span class="status status--{{ $row['status'] }}">{{ ucfirst($row['status']) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <aside class="panel-card" aria-labelledby="staff-alerts">
            <header class="panel-card__header">
                <h2 id="staff-alerts">Inventory alerts</h2>
                <a class="sub" href="{{ route('staff.inventory.index') }}">View all</a>
            </header>
            <div class="panel-card__body">
                @if (count($inventoryAlerts))
                    <ul class="alert-list" role="list">
                        @foreach ($inventoryAlerts as $alert)
                            <li>
                                <span>{{ $alert['name'] }}</span>
                                <span class="pill pill--{{ $alert['tone'] }}">{{ $alert['tag'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-secondary">No alerts. You're good to go.</p>
                @endif
            </div>
        </aside>
    </div>
@endsection
