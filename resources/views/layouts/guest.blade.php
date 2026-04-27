@props([
    'pageTitle' => 'Sign in',
])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @include('partials.seo', [
        'pageTitle'   => $pageTitle ?? 'Sign in',
        'description' => 'Sign in or register for UNOclinic, a web-based clinic management system for patient visits, medical certificates, referrals, and inventory.',
        'robots'      => 'noindex,nofollow',
    ])

    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
    <a class="skip-link" href="#uno-auth">Skip to content</a>

    <main class="landing" role="main">
        {{-- LEFT: slideshow (shared with the landing page) --}}
        @include('partials.showcase')

        {{-- RIGHT: auth form --}}
        <section class="landing__panel" id="uno-auth">
            <div class="landing__panel-inner">
                <div class="brand">
                    <div class="logo" aria-hidden="true">U</div>
                    <div>
                        <div class="name">UNOclinic</div>
                        <span class="tag">Clinic Management System</span>
                    </div>
                </div>

                {{ $slot }}

                <p class="landing__hint" style="margin-top:1.25rem;">
                    <a href="{{ route('home') }}">&larr; Back to home</a>
                </p>
            </div>
        </section>
    </main>
</body>
</html>
