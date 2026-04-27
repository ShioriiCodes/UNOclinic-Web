@php
    /**
     * Reusable SEO partial.
     *
     * Accepts (all optional):
     *   $pageTitle    string  Page-specific title (defaults to layout title).
     *   $description  string  Meta description (<= 160 chars recommended).
     *   $keywords     string  Comma-separated keywords.
     *   $robots       string  'index,follow' (public) or 'noindex,nofollow' (private).
     *   $canonical    string  Canonical URL (defaults to current URL).
     *   $ogImage      string  Absolute URL to the Open Graph image.
     *   $ogType       string  Open Graph type (default: 'website').
     *   $jsonLd       array   Structured data object; will be JSON-encoded.
     */

    $appName     = config('app.name', 'UNOclinic');
    $pageTitle   = $pageTitle   ?? trim(View::hasSection('title') ? View::getSection('title') : $appName);
    $fullTitle   = $pageTitle && $pageTitle !== $appName
        ? ($pageTitle . ' - ' . $appName)
        : $appName;
    $description = $description ?? 'UNOclinic is a web-based clinic management system for scheduling patient visits, issuing medical certificates, managing referrals, and tracking clinic inventory.';
    $keywords    = $keywords    ?? 'clinic management system, UNOclinic, medical certificate, patient records, school clinic, referral, health records, clinic inventory, Laravel';
    $robots      = $robots      ?? 'index,follow';
    $canonical   = $canonical   ?? url()->current();
    $ogImage     = $ogImage     ?? asset('images/og-cover.png');
    $ogType      = $ogType      ?? 'website';
    $locale      = str_replace('-', '_', app()->getLocale() ?: 'en_US');
    if (!str_contains($locale, '_')) { $locale .= '_US'; }

    $defaultLd = [
        '@context'    => 'https://schema.org',
        '@type'       => 'WebSite',
        'name'        => $appName,
        'url'         => url('/'),
        'description' => $description,
    ];
    $jsonLd = $jsonLd ?? $defaultLd;
@endphp

<title>{{ $fullTitle }}</title>
<meta name="description"       content="{{ $description }}">
<meta name="keywords"          content="{{ $keywords }}">
<meta name="author"            content="{{ $appName }}">
<meta name="robots"            content="{{ $robots }}">
<meta name="theme-color"       content="#F97316">
<meta name="format-detection"  content="telephone=no">
<link rel="canonical" href="{{ $canonical }}">

{{-- Open Graph --}}
<meta property="og:site_name"   content="{{ $appName }}">
<meta property="og:type"        content="{{ $ogType }}">
<meta property="og:title"       content="{{ $pageTitle }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url"         content="{{ $canonical }}">
<meta property="og:image"       content="{{ $ogImage }}">
<meta property="og:locale"      content="{{ $locale }}">

{{-- Twitter Card --}}
<meta name="twitter:card"        content="summary_large_image">
<meta name="twitter:title"       content="{{ $pageTitle }}">
<meta name="twitter:description" content="{{ $description }}">
<meta name="twitter:image"       content="{{ $ogImage }}">

{{-- Structured data --}}
<script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>

{{-- Favicons --}}
<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
<link rel="alternate icon" href="{{ asset('favicon.ico') }}">

{{-- Performance hints --}}
<link rel="preconnect" href="{{ url('/') }}" crossorigin>
<link rel="dns-prefetch" href="{{ url('/') }}">
