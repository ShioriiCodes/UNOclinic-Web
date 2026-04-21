<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

    @php
        $jsonLd = [
            '@context' => 'https://schema.org',
            '@graph'   => [
                [
                    '@type'       => 'Organization',
                    '@id'         => url('/') . '#organization',
                    'name'        => config('app.name', 'UNOclinic'),
                    'url'         => url('/'),
                    'logo'        => asset('favicon.svg'),
                    'description' => 'UNOclinic is a web-based clinic management system for scheduling patient visits, issuing medical certificates, managing referrals, and tracking clinic inventory.',
                ],
                [
                    '@type'       => 'WebSite',
                    '@id'         => url('/') . '#website',
                    'name'        => config('app.name', 'UNOclinic'),
                    'url'         => url('/'),
                    'publisher'   => ['@id' => url('/') . '#organization'],
                    'description' => 'Web-based clinic management system for patient records, visits, certificates, referrals and inventory.',
                    'inLanguage'  => str_replace('_', '-', app()->getLocale() ?: 'en'),
                ],
                [
                    '@type'               => 'SoftwareApplication',
                    'name'                => config('app.name', 'UNOclinic'),
                    'applicationCategory' => 'HealthApplication',
                    'operatingSystem'     => 'Web',
                    'description'         => 'Clinic management platform for schools and small clinics.',
                    'offers'              => [
                        '@type'         => 'Offer',
                        'price'         => '0',
                        'priceCurrency' => 'PHP',
                    ],
                ],
            ],
        ];
    @endphp

    @include('partials.seo', [
        'pageTitle'   => 'UNOclinic - Web-Based Clinic Management System',
        'description' => 'UNOclinic is a web-based clinic management system for scheduling patient visits, issuing medical certificates, managing referrals, and tracking clinic inventory.',
        'keywords'    => 'clinic management system, UNOclinic, medical certificate, patient records, school clinic, health records, referral, clinic inventory, Laravel',
        'robots'      => 'index,follow',
        'ogType'      => 'website',
        'jsonLd'      => $jsonLd,
    ])

    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
    <a class="skip-link" href="#uno-landing">Skip to content</a>

    <main class="landing" role="main">
        {{-- LEFT: slideshow --}}
        @include('partials.showcase')

        {{-- RIGHT: marketing panel --}}
        <section class="landing__panel" id="uno-landing">
            <div class="landing__panel-inner">
                <div class="brand">
                    <div class="logo" aria-hidden="true">U</div>
                    <div>
                        <div class="name">UNOclinic</div>
                        <span class="tag">Clinic Management System</span>
                    </div>
                </div>

                <h1>Run your clinic with confidence.</h1>
                <p class="lead">
                    A web-based clinic management system for scheduling patient visits,
                    issuing medical certificates, managing referrals, and tracking clinic inventory.
                </p>

                <div class="landing__actions">
                    @auth
                        <a class="btn btn-primary" href="{{ route('dashboard') }}">Go to dashboard</a>
                    @else
                        <a class="btn btn-primary" href="{{ route('login') }}">Log in</a>
                        @if (Route::has('register'))
                            <a class="btn btn-accent" href="{{ route('register') }}">Create an account</a>
                        @endif
                    @endauth
                </div>

                <p class="landing__hint">Secure, role-based access for administrators, staff, and clients.</p>
            </div>
        </section>
    </main>
</body>
</html>
