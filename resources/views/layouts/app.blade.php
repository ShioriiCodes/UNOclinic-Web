{{--
    Slot-based authenticated layout used by <x-app-layout> (currently the
    profile page). Intentionally mirrors layouts/uno.blade.php so users get
    the SAME polished shell (sidebar + topbar + footer) no matter which
    layout a page picks.

    Exposes two slots:
        {{ $header }} - optional; used as the topbar page title.
        {{ $slot }}   - required; the page body.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        /** @var \App\Models\User|null $authUser */
        $authUser  = auth()->user();
        $role      = optional($authUser?->role)->name ?? 'guest';
        $area      = $role === 'admin' ? 'admin' : ($role === 'staff' ? 'staff' : 'client');

        // $header comes from <x-slot name="header">...</x-slot>.
        // It can be a plain string or escaped content from the caller.
        $pageTitle = isset($header)
            ? trim(strip_tags((string) $header)) ?: 'Profile'
            : 'Profile';
        $pageEyebrow = match ($area) {
            'admin' => 'Administrator',
            'staff' => 'Staff',
            default => 'Client',
        };
        $notifications = $notifications ?? ($authUser
            ? \App\Models\Notification::query()->where('user_id', $authUser->id)->latest('id')->limit(10)->get()
            : collect());
        $unreadCount = $unreadCount ?? ($authUser
            ? \App\Models\Notification::query()->where('user_id', $authUser->id)->where('is_read', false)->count()
            : 0);
    @endphp

    @include('partials.seo', [
        'pageTitle'   => $pageTitle,
        'description' => 'Manage your UNOclinic profile and account settings.',
        'robots'      => 'noindex,nofollow',
    ])

    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
    <a class="skip-link" href="#uno-content">Skip to content</a>

    <div class="uno-app">
        @include('partials.sidebar', compact('authUser', 'role', 'area'))

        {{-- Mobile backdrop for sidebar drawer --}}
        <div class="sidebar-backdrop" data-sidebar-backdrop aria-hidden="true"></div>

        <div class="main">
            @include('partials.topbar', compact('authUser', 'role', 'pageTitle', 'pageEyebrow', 'notifications', 'unreadCount'))

            <main id="uno-content" class="content dashboard-wrapper" role="main">
                @if (session('status'))
                    <div class="alert alert-success" data-auto-dismiss role="status">{{ session('status') }}</div>
                @endif

                {{ $slot }}
            </main>

            <footer class="app-footer" role="contentinfo">
                <div>&copy; {{ now()->year }} UNOclinic &middot; Web-Based Clinic Management System</div>
                <div>
                    {{-- <a href="{{ route('home') }}">Home</a> --}}
                    {{-- <span aria-hidden="true" style="margin: 0 .35rem;">&middot;</span> --}}
                    <a href="{{ route('profile.edit') }}">Profile</a>
                </div>
            </footer>
        </div>
    </div>

    @include('partials.confirm-dialog')
</body>
</html>
