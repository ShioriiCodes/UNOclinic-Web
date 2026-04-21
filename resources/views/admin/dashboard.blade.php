@extends('layouts.uno')

@section('title', 'Admin Dashboard')
@section('eyebrow', 'Administrator')

@section('content')
    @include('partials.dashboard.welcome-banner', [
        'role'     => 'admin',
        'user'     => auth()->user(),
        'headline' => $headline,
        'subtext'  => $subtext,
    ])

    {{-- KPIs --}}
    <section aria-labelledby="admin-kpis">
        <div class="section-header">
            <h2 id="admin-kpis">Today at a glance</h2>
            <span class="sub">Live overview of clinic operations</span>
        </div>
        <div class="stats-grid">
            @foreach ($stats as $stat)
                @include('partials.dashboard.stat-card', $stat)
            @endforeach
        </div>
    </section>

    {{-- Quick actions --}}
    <section aria-labelledby="admin-actions">
        <div class="section-header">
            <h2 id="admin-actions">Quick actions</h2>
            <span class="sub">Jump straight to common tasks</span>
        </div>
        <div class="quick-actions">
            @foreach ($actions as $action)
                @include('partials.dashboard.action-card', $action)
            @endforeach
        </div>
    </section>

    {{-- Recent activity + inventory alerts --}}
    <div class="content-grid">
        <section class="table-card" aria-labelledby="admin-activity">
            <header class="table-card__header">
                <h2 id="admin-activity">Recent clinic activity</h2>
                <span class="sub">Last 24 hours</span>
            </header>
            <ul class="activity-list" role="list">
                @foreach ($recentActivity as $item)
                    <li>
                        <span class="activity-dot activity-dot--{{ $item['dot'] }}" aria-hidden="true"></span>
                        <div class="activity-body">
                            <div class="activity-title">{{ $item['title'] }}</div>
                            <span class="activity-meta">{!! $item['meta'] !!}</span>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>

        <aside class="panel-card" aria-labelledby="admin-inventory">
            <header class="panel-card__header">
                <h2 id="admin-inventory">Inventory alerts</h2>
                <a class="sub" href="{{ route('admin.inventory.index') }}">View all</a>
            </header>
            <div class="panel-card__body">
                <ul class="alert-list" role="list">
                    @foreach ($inventoryAlerts as $alert)
                        <li>
                            <span>{{ $alert['name'] }}</span>
                            <span class="pill pill--{{ $alert['tone'] }}">{{ $alert['tag'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </aside>
    </div>
@endsection
