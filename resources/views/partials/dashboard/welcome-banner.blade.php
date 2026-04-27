{{--
    Welcome banner used at the top of every role dashboard.
    Props:
        $role      : string (admin | staff | client)
        $user      : App\Models\User
        $headline  : string  e.g. 'Good morning, Maria.'
        $subtext   : string  role-appropriate hint
--}}
@php
    $role     = $role ?? 'client';
    $headline = $headline ?? 'Welcome back.';
    $subtext  = $subtext ?? 'Here is a quick overview of your clinic activity.';
    $now      = \Illuminate\Support\Carbon::now();
@endphp

<section class="welcome-banner welcome-banner--{{ $role }}" aria-labelledby="uno-welcome-title">
    <div class="welcome-banner__inner">
        <div class="welcome-banner__text">
            <span class="welcome-banner__eyebrow">{{ ucfirst($role) }} workspace</span>
            <h1 id="uno-welcome-title">{{ $headline }}</h1>
            <p>{{ $subtext }}</p>
        </div>
        <div class="welcome-banner__meta" aria-hidden="true">
            <strong>{{ $now->format('l') }}</strong>
            <span>{{ $now->format('F j, Y') }}</span>
            <span>{{ $now->format('g:i A') }}</span>
        </div>
    </div>
</section>
