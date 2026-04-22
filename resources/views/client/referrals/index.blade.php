@extends('layouts.uno')
@section('title', 'My Referrals')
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
            <h1>My Referrals</h1>
            <p class="sub">Track where the clinic has referred you for further medical management.</p>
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
                No patient record is currently linked to your account, so we can't show your referrals.
                Please visit the clinic or contact the administrator to have your record linked.
            </p>
            <a href="{{ route('client.dashboard') }}" class="btn btn-primary">Back to dashboard</a>
        </div>
    @else
        <form class="filter-bar filter-bar--inventory"
              method="GET"
              action="{{ route('client.referrals.index') }}"
              aria-label="Filter my referrals">
            <div class="filter-bar__select">
                <label for="r-status" class="sr-only">Status</label>
                <select id="r-status" name="status" class="form-control">
                    <option value="">All statuses</option>
                    @foreach (\App\Models\Referral::STATUSES as $s)
                        <option value="{{ $s }}" @selected($status === $s)>{{ ucfirst(str_replace('_',' ', $s)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-bar__select">
                <label for="r-date" class="sr-only">Referral date</label>
                <input id="r-date" type="date" name="date" value="{{ $date }}" class="form-control">
            </div>
            <div class="filter-bar__actions">
                <button type="submit" class="btn btn-primary">Apply</button>
                @if ($hasFilters)
                    <a href="{{ route('client.referrals.index') }}" class="btn btn-outline">Clear</a>
                @endif
            </div>
        </form>

        @if ($referrals->isEmpty())
            <div class="empty-state" role="status">
                <div class="empty-state__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                    </svg>
                </div>
                <h2>No referrals on record</h2>
                <p>Any referral for further medical management will appear here once the clinic creates it.</p>
            </div>
        @else
            <div class="table-card card">
                <div class="table-scroll">
                    <table class="uno-table referrals-table" aria-label="My referrals">
                        <thead>
                            <tr>
                                <th scope="col">Referral date</th>
                                <th scope="col">Referred to</th>
                                <th scope="col">Reason</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="col-actions" aria-label="Actions"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($referrals as $referral)
                                <tr>
                                    <td>
                                        <div class="visit-date">
                                            <span class="visit-date__main">{{ optional($referral->referral_date)->format('M j, Y') }}</span>
                                            @if ($referral->follow_up_date)
                                                <span class="visit-date__sub">Follow-up: {{ $referral->follow_up_date->format('M j, Y') }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>{{ $referral->referred_to }}</td>
                                    <td class="col-wrap">{{ \Illuminate\Support\Str::limit($referral->reason, 80) }}</td>
                                    <td>
                                        <span class="status-pill status-pill--{{ $referral->status }}">{{ $referral->status_label }}</span>
                                    </td>
                                    <td class="col-actions">
                                        <a href="{{ route('client.referrals.show', $referral) }}" class="btn btn-outline btn-sm" aria-label="View referral">View</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if (method_exists($referrals, 'links'))
                    <div class="table-card__footer">
                        {{ $referrals->links() }}
                    </div>
                @endif
            </div>
        @endif
    @endunless
@endsection
