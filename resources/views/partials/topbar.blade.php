{{--
    App topbar.
    Expects:
        $authUser  : App\Models\User|null
        $role      : string (admin|staff|client|guest)
        $pageTitle : string (e.g. 'Admin Dashboard')
        $pageEyebrow : string|null (e.g. 'Overview')
--}}
@php
    $initial = strtoupper(substr($authUser?->name ?? 'U', 0, 1));
    $roleClass = 'role-badge role-badge--' . ($role === 'admin' ? 'admin' : ($role === 'staff' ? 'staff' : 'client'));
    $notifications = $notifications ?? collect();
    $unreadCount = (int) ($unreadCount ?? 0);
@endphp

<header class="topbar" role="banner">
    <div class="topbar-left">
        <button type="button"
                class="sidebar-toggle"
                data-sidebar-toggle
                aria-label="Toggle navigation"
                aria-expanded="false">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="3" y1="6"  x2="21" y2="6"></line>
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
        </button>

        <div class="topbar-title" aria-live="polite">
            @isset($pageEyebrow)
                <span class="page-eyebrow">{{ $pageEyebrow }}</span>
            @endisset
            <span class="page-title">{{ $pageTitle ?? 'Dashboard' }}</span>
        </div>
    </div>

    {{-- Search (UI-only for now; wire to a search controller later) --}}
    <form class="topbar-search" role="search" action="#" method="GET" aria-label="Site search">
        <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
             stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="11" cy="11" r="7"/>
            <line x1="21" y1="21" x2="16.65" y2="16.65"/>
        </svg>
        <label for="uno-search" class="sr-only" style="position:absolute; left:-9999px;">Search</label>
        <input id="uno-search" type="search" name="q" placeholder="Search patients, visits, certificates..." autocomplete="off">
    </form>

    <div class="topbar-right">
        <div class="notification-wrap" data-notification-wrap>
            <button
                type="button"
                class="icon-btn"
                data-notification-toggle
                aria-expanded="false"
                aria-label="Notifications"
            >
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/>
                    <path d="M10 21a2 2 0 0 0 4 0"/>
                </svg>
                @if($unreadCount > 0)
                    <span class="notification-badge" data-notification-badge>{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                @endif
            </button>

            <div class="notification-dropdown" data-notification-dropdown hidden>
                <div class="notification-dropdown__head">
                    <strong>Notifications</strong>
                    <span data-notification-unread-label>{{ $unreadCount }} unread</span>
                </div>

                <div class="notification-list">
                    @forelse($notifications as $notification)
                        <a
                            href="{{ $notification->link ?: '#' }}"
                            class="notification-item {{ $notification->is_read ? '' : 'is-unread' }}"
                            data-notification-item
                            data-read-url="{{ route('notifications.read', $notification) }}"
                            data-is-read="{{ $notification->is_read ? '1' : '0' }}"
                        >
                            <div class="notification-item__title">{{ $notification->title }}</div>
                            @if(!empty($notification->message))
                                <div class="notification-item__message">{{ $notification->message }}</div>
                            @endif
                            <div class="notification-item__meta">
                                <span>{{ $notification->created_at?->diffForHumans() }}</span>
                                @if(! $notification->is_read)
                                    <span class="notification-item__dot"></span>
                                @endif
                            </div>
                        </a>
                    @empty
                        <div class="notification-empty">No notifications yet.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="user-chip" role="group" aria-label="Signed-in user">
            <div class="avatar" aria-hidden="true">{{ $initial }}</div>
            <div class="who">
                <span class="name">{{ $authUser?->name ?? 'Guest' }}</span>
                <span class="{{ $roleClass }}" style="margin-top:2px;">{{ ucfirst($role) }}</span>
            </div>
        </div>
    </div>
</header>
