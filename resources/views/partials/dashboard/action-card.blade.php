{{--
    Quick-action card (rendered as an <a>).
    Props:
        $title    : string   'Add patient'
        $hint     : string   'Create a new patient record'
        $href     : string   '#' or route(...)
        $icon     : string   key in icons map
        $tone     : string   primary|accent|success|warning
        $disabled : bool?    if true, render as button-like div (not clickable)
--}}
@php
    $title    = $title    ?? 'Quick action';
    $hint     = $hint     ?? '';
    $href     = $href     ?? '#';
    $icon     = $icon     ?? 'plus';
    $tone     = $tone     ?? 'primary';
    $disabled = $disabled ?? false;

    $icons = [
        'plus'         => '<svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>',
        'patient-add'  => '<svg viewBox="0 0 24 24"><circle cx="10" cy="8" r="4"/><path d="M2 21c0-4 3-7 8-7"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="16" y1="11" x2="22" y2="11"/></svg>',
        'visit-add'    => '<svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="3" y1="10" x2="21" y2="10"/><line x1="12" y1="14" x2="12" y2="18"/><line x1="10" y1="16" x2="14" y2="16"/></svg>',
        'approve'      => '<svg viewBox="0 0 24 24"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6"/><path d="M9 14l2 2 4-4"/></svg>',
        'inventory'    => '<svg viewBox="0 0 24 24"><path d="M3 7l9-4 9 4-9 4-9-4z"/><path d="M3 7v10l9 4 9-4V7"/></svg>',
        'referral'     => '<svg viewBox="0 0 24 24"><path d="M7 7h7a4 4 0 0 1 0 8H5"/><polyline points="8 18 5 15 8 12"/></svg>',
        'certificate'  => '<svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="5"/><path d="M8 13l-2 8 6-3 6 3-2-8"/></svg>',
        'profile'      => '<svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/></svg>',
        'records'      => '<svg viewBox="0 0 24 24"><path d="M20 11V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h8"/><path d="M12 9h4M8 9h.01M8 13h.01M8 17h.01M12 13h4M13 18l2 2 4-4"/></svg>',
        'history'      => '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
        'request'      => '<svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H8l-5 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
    ];
    $iconSvg = $icons[$icon] ?? $icons['plus'];

    $tag      = $disabled ? 'div' : 'a';
    $attrs    = $disabled ? 'role="button" aria-disabled="true" tabindex="-1"' : "href=\"{$href}\"";
@endphp

<{{ $tag }} class="action-card" {!! $attrs !!}>
    <span class="action-card__icon action-card__icon--{{ $tone }}" aria-hidden="true">
        {!! $iconSvg !!}
    </span>
    <span class="action-card__body">
        <span class="action-card__title">{{ $title }}</span>
        @if ($hint)
            <span class="action-card__hint">{{ $hint }}</span>
        @endif
    </span>
    <span class="action-card__chevron" aria-hidden="true">
        <svg viewBox="0 0 24 24"><polyline points="9 6 15 12 9 18"/></svg>
    </span>
</{{ $tag }}>
