{{--
    Reusable KPI card.
    Props (via @include(...with[...])):
        $label    : string   'Total patients'
        $value    : string|int
        $icon     : string   key from $icons map in this partial (patients|visits|certificates|referrals|inventory|alerts|requests|checkmark|users|clock)
        $tone     : string   primary|accent|success|warning|danger|info  (controls icon tint)
        $delta    : string?  '+12 this week'
        $trend    : string?  up|down|flat
--}}
@php
    $label = $label ?? 'Metric';
    $value = $value ?? '—';
    $icon  = $icon  ?? 'patients';
    $tone  = $tone  ?? 'primary';
    $delta = $delta ?? null;
    $trend = $trend ?? 'flat';

    $icons = [
        'patients'     => '<svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/></svg>',
        'visits'       => '<svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
        'certificates' => '<svg viewBox="0 0 24 24"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6"/><path d="M9 14l2 2 4-4"/></svg>',
        'referrals'    => '<svg viewBox="0 0 24 24"><path d="M7 7h7a4 4 0 0 1 0 8H5"/><polyline points="8 18 5 15 8 12"/><circle cx="18" cy="8" r="2"/></svg>',
        'inventory'    => '<svg viewBox="0 0 24 24"><path d="M3 7l9-4 9 4-9 4-9-4z"/><path d="M3 7v10l9 4 9-4V7"/><line x1="12" y1="11" x2="12" y2="21"/></svg>',
        'alerts'       => '<svg viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
        'requests'     => '<svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H8l-5 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
        'checkmark'    => '<svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>',
        'users'        => '<svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2 21c0-3.5 3-6 7-6s7 2.5 7 6"/><circle cx="17" cy="6" r="2.5"/></svg>',
        'clock'        => '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
        'announcement' => '<svg viewBox="0 0 24 24"><path d="M3 11l18-8v18l-18-8V11z"/><path d="M11 15v4a2 2 0 0 0 4 0v-2"/></svg>',
    ];
    $iconSvg = $icons[$icon] ?? $icons['patients'];
@endphp

<article class="stat-card" aria-label="{{ $label }}: {{ $value }}">
    <div class="stat-card__icon stat-card__icon--{{ $tone }}" aria-hidden="true">
        {!! $iconSvg !!}
    </div>
    <div class="stat-card__body">
        <span class="stat-card__label">{{ $label }}</span>
        <span class="stat-card__value">{{ $value }}</span>
        @if ($delta)
            <span class="stat-card__delta stat-card__delta--{{ $trend }}">
                @if ($trend === 'up')
                    <svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="6 14 12 8 18 14"/>
                    </svg>
                @elseif ($trend === 'down')
                    <svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="6 10 12 16 18 10"/>
                    </svg>
                @else
                    <svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="5" y1="12" x2="19" y2="12"/>
                    </svg>
                @endif
                {{ $delta }}
            </span>
        @endif
    </div>
</article>
