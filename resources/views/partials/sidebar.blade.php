{{--
    Role-aware sidebar for the UNOclinic app shell.
    Expects:
        $authUser : App\Models\User|null
        $role     : string   (admin | staff | client | guest)
        $area     : string   (admin | staff | client)
--}}
@php
    /**
     * Tiny inline helper: render a nav link only if the target route exists.
     * If it doesn't exist yet, render a disabled/placeholder link so the UI
     * reflects the intended menu without breaking route binding.
     */
    $navLink = function (string $label, ?string $routeName, string $icon, bool $isActive = false, ?string $tag = null) {
        $exists = $routeName && \Illuminate\Support\Facades\Route::has($routeName);
        $classes = 'nav-link' . ($isActive ? ' active' : '') . (! $exists ? ' is-disabled' : '');
        $href = $exists ? route($routeName) : '#';
        $aria = $isActive ? ' aria-current="page"' : '';
        $tagHtml = $tag ? '<span class="nav-tag" aria-hidden="true">' . e($tag) . '</span>' : '';

        return <<<HTML
            <a class="{$classes}" href="{$href}"{$aria}>
                <span class="nav-icon" aria-hidden="true">{$icon}</span>
                <span class="nav-label">{$label}</span>
                {$tagHtml}
            </a>
        HTML;
    };

    $icons = [
        'dashboard'    => '<svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>',
        'patients'     => '<svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2 21c0-3.5 3-6 7-6s7 2.5 7 6"/><circle cx="17" cy="6" r="2.5"/><path d="M22 18c0-2.5-2-4.5-5-4.5"/></svg>',
        'visits'       => '<svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
        'certificates' => '<svg viewBox="0 0 24 24"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6"/><path d="M9 14l2 2 4-4"/></svg>',
        'referrals'    => '<svg viewBox="0 0 24 24"><path d="M7 7h7a4 4 0 0 1 0 8H5"/><polyline points="8 18 5 15 8 12"/><circle cx="18" cy="8" r="2"/></svg>',
        'inventory'    => '<svg viewBox="0 0 24 24"><path d="M3 7l9-4 9 4-9 4-9-4z"/><path d="M3 7v10l9 4 9-4V7"/><line x1="12" y1="11" x2="12" y2="21"/></svg>',
        'reports'      => '<svg viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/></svg>',
        'users'        => '<svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2 21c0-3.5 3-6 7-6s7 2.5 7 6"/><circle cx="17" cy="6" r="2.5"/><path d="M22 18c0-2.5-2-4.5-5-4.5"/></svg>',
        'settings'     => '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .4 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.9-.4 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1-1.5 1.7 1.7 0 0 0-1.9.4l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .4-1.9 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1 1.7 1.7 0 0 0-.4-1.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.9.4h.1a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.9-.4l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.4 1.9v.1a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></svg>',
        'profile'      => '<svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/></svg>',
        'records'      => '<svg viewBox="0 0 24 24"><path d="M20 11.08V8l-6-6H6a2 2 0 0 0-2 2v16c0 1.1.9 2 2 2h7"/><polyline points="14 3 14 8 19 8"/><path d="M15 18a3 3 0 1 0 6 0 3 3 0 0 0-6 0zM15 18l-2 4"/></svg>',
        'requests'     => '<svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H8l-5 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
        'logout'       => '<svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>',
    ];
@endphp

<aside class="sidebar" aria-label="Primary navigation">
    <div class="brand">
        <div class="logo" aria-hidden="true">U</div>
        <div class="name">UNOclinic</div>
    </div>

    <nav class="sidebar-nav" aria-label="{{ ucfirst($area) }} navigation">
        @if ($area === 'admin')
            <div class="nav-section">Overview</div>
            {!! $navLink('Dashboard', 'admin.dashboard', $icons['dashboard'], request()->routeIs('admin.dashboard')) !!}

            <div class="nav-section">Clinic</div>
            {!! $navLink('Patients',         'admin.patients.index',     $icons['patients'],     request()->routeIs('admin.patients.*')) !!}
            {!! $navLink('Visits',           'admin.visits.index',       $icons['visits'],       request()->routeIs('admin.visits.*')) !!}
            {!! $navLink('Health Certificates', 'admin.certificates.index', $icons['certificates'], request()->routeIs('admin.certificates.*')) !!}
            {!! $navLink('Referrals',        'admin.referrals.index',    $icons['referrals'],    request()->routeIs('admin.referrals.*')) !!}
            {!! $navLink('Service Requests', 'admin.requests.index',     $icons['requests'],     request()->routeIs('admin.requests.*')) !!}
            {!! $navLink('Inventory',        'admin.inventory.index',    $icons['inventory'],    request()->routeIs('admin.inventory.*')) !!}

            <div class="nav-section">Manage</div>
            {!! $navLink('Reports',  'admin.reports.index', $icons['reports'],  request()->routeIs('admin.reports.*')) !!}
            {!! $navLink('Users',    'admin.users.index',   $icons['users'],    request()->routeIs('admin.users.*')) !!}
            {!! $navLink('Settings', 'admin.settings',      $icons['settings'], request()->routeIs('admin.settings*')) !!}

        @elseif ($area === 'staff')
            <div class="nav-section">Overview</div>
            {!! $navLink('Dashboard', 'staff.dashboard', $icons['dashboard'], request()->routeIs('staff.dashboard')) !!}

            <div class="nav-section">Clinic</div>
            {!! $navLink('Patients',         'staff.patients.index',     $icons['patients'],     request()->routeIs('staff.patients.*')) !!}
            {!! $navLink('Visits',           'staff.visits.index',       $icons['visits'],       request()->routeIs('staff.visits.*')) !!}
            {!! $navLink('Health Certificates', 'staff.certificates.index', $icons['certificates'], request()->routeIs('staff.certificates.*')) !!}
            {!! $navLink('Referrals',        'staff.referrals.index',    $icons['referrals'],    request()->routeIs('staff.referrals.*')) !!}
            {!! $navLink('Service Requests', 'staff.requests.index',     $icons['requests'],     request()->routeIs('staff.requests.*')) !!}
            {!! $navLink('Inventory',        'staff.inventory.index',    $icons['inventory'],    request()->routeIs('staff.inventory.*')) !!}
            {!! $navLink('Reports',          'staff.reports.index',      $icons['reports'],      request()->routeIs('staff.reports.*')) !!}

        @else
            <div class="nav-section">Overview</div>
            {!! $navLink('Dashboard', 'client.dashboard', $icons['dashboard'], request()->routeIs('client.dashboard')) !!}

            <div class="nav-section">My clinic</div>
            {!! $navLink('My Patient Record', 'client.my-record',          $icons['records'],      request()->routeIs('client.my-record')) !!}
            {!! $navLink('My Visits',         'client.visits.index',       $icons['visits'],       request()->routeIs('client.visits.*')) !!}
            {!! $navLink('My Certificates',   'client.certificates.index', $icons['certificates'], request()->routeIs('client.certificates.*')) !!}
            {!! $navLink('My Referrals',      'client.referrals.index',    $icons['referrals'],    request()->routeIs('client.referrals.*')) !!}
            {!! $navLink('My Requests',       'client.requests.index',     $icons['requests'],     request()->routeIs('client.requests.*')) !!}
        @endif
    </nav>

    <div class="sidebar-footer">
        <div class="nav-section">Account</div>
        {!! $navLink(
            $area === 'client' ? 'My Profile' : 'Profile',
            $area === 'client' ? 'client.profile' : 'profile.edit',
            $icons['profile'],
            $area === 'client' ? request()->routeIs('client.profile') : request()->routeIs('profile.*')
        ) !!}

        <form method="POST" action="{{ route('logout') }}" class="sidebar-logout">
            @csrf
            <button type="submit"
                    class="nav-link"
                    data-confirm="You'll need to sign in again to access your account."
                    data-confirm-title="Log out of UNOclinic?"
                    data-confirm-ok="Log out"
                    data-confirm-cancel="Stay signed in"
                    data-confirm-tone="primary"
                    data-confirm-icon="logout">
                <span class="nav-icon" aria-hidden="true">{!! $icons['logout'] !!}</span>
                <span class="nav-label">Log out</span>
            </button>
        </form>
    </div>
</aside>
