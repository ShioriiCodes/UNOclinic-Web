<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @include('partials.seo', [
        'pageTitle'   => isset($header) ? (is_string($header) ? $header : 'Profile') : 'Profile',
        'description' => 'Manage your UNOclinic profile and account settings.',
        'robots'      => 'noindex,nofollow',
    ])

    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
    <a class="skip-link" href="#uno-content">Skip to content</a>

    @php
        /** @var \App\Models\User|null $authUser */
        $authUser = auth()->user();
        $role = optional($authUser?->role)->name ?? 'guest';
        $area = $role === 'admin' ? 'admin' : ($role === 'staff' ? 'staff' : 'client');
    @endphp

    <div class="uno-app">
        <aside class="sidebar" aria-label="Primary navigation">
            <div class="brand">
                <div class="logo" aria-hidden="true">U</div>
                <div><div class="name">UNOclinic</div></div>
            </div>

            @if ($area === 'admin')
                <div class="nav-section">Admin</div>
                <a class="nav-link" href="{{ route('admin.dashboard') }}">Dashboard</a>
                <div class="nav-section">Clinic</div>
                <a class="nav-link" href="{{ route('admin.patients.index') }}">Patients</a>
                <a class="nav-link" href="{{ route('admin.visits.index') }}">Visits</a>
                <a class="nav-link" href="{{ route('admin.certificates.index') }}">Certificates</a>
                <a class="nav-link" href="{{ route('admin.referrals.index') }}">Referrals</a>
                <a class="nav-link" href="{{ route('admin.inventory.index') }}">Inventory</a>
            @elseif ($area === 'staff')
                <div class="nav-section">Staff</div>
                <a class="nav-link" href="{{ route('staff.dashboard') }}">Dashboard</a>
                <div class="nav-section">Clinic</div>
                <a class="nav-link" href="{{ route('staff.patients.index') }}">Patients</a>
                <a class="nav-link" href="{{ route('staff.visits.index') }}">Visits</a>
                <a class="nav-link" href="{{ route('staff.certificates.index') }}">Certificates</a>
                <a class="nav-link" href="{{ route('staff.referrals.index') }}">Referrals</a>
                <a class="nav-link" href="{{ route('staff.inventory.index') }}">Inventory</a>
            @else
                <div class="nav-section">Client</div>
                <a class="nav-link" href="{{ route('client.dashboard') }}">Dashboard</a>
                <a class="nav-link" href="{{ route('client.visits.index') }}">My Visits</a>
                <a class="nav-link" href="{{ route('client.certificates.index') }}">My Certificates</a>
            @endif

            <div class="nav-section">Account</div>
            <a class="nav-link active" href="{{ route('profile.edit') }}">Profile</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="nav-link"
                        data-confirm="Log out of UNOclinic?"
                        style="background:none; border:none; width:100%; text-align:left; cursor:pointer;">
                    Log out
                </button>
            </form>
        </aside>

        <div class="sidebar-backdrop" data-sidebar-backdrop aria-hidden="true"></div>

        <div class="main">
            <header class="topbar" role="banner">
                <div class="flex gap-1" style="align-items:center;">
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
                    <h1 class="page-title" style="font-size:1rem; font-weight:600; margin:0;">
                        {{ isset($header) ? $header : 'Profile' }}
                    </h1>
                </div>

                <div class="user-menu">
                    <div class="who">
                        Signed in as <strong>{{ $authUser?->name }}</strong>
                        <span class="badge badge-accent" style="margin-left:.4rem;">{{ ucfirst($role) }}</span>
                    </div>
                </div>
            </header>

            <main id="uno-content" class="content" role="main">
                @if (session('status'))
                    <div class="alert alert-success" data-auto-dismiss>{{ session('status') }}</div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>
