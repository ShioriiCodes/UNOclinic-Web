<x-app-layout>
    <x-slot name="header">Profile</x-slot>

    @php
        $user    = auth()->user();
        $role    = optional($user?->role)->name ?? 'user';
        $roleKey = in_array($role, ['admin', 'staff', 'client'], true) ? $role : 'client';
    @endphp

    <div class="page-header">
        <div>
            <h1>Account &amp; Profile</h1>
            <p class="sub">Update your personal details, password, and security preferences.</p>
        </div>
    </div>

    <div class="profile-layout">
        {{-- LEFT: account summary card --}}
        <aside class="panel-card profile-summary" aria-labelledby="account-summary">
            <h2 id="account-summary" class="sr-only">Account summary</h2>

            <div class="profile-summary__avatar" aria-hidden="true">
                {{ strtoupper(mb_substr($user->name ?? '?', 0, 1)) }}
            </div>
            <p class="profile-summary__name">{{ $user->name }}</p>
            <p class="profile-summary__email">{{ $user->email }}</p>
            <p class="profile-summary__role">
                <span class="role-badge role-badge--{{ $roleKey }}">{{ ucfirst($role) }}</span>
            </p>

            <dl class="profile-summary__meta">
                <div>
                    <dt>Joined</dt>
                    <dd>{{ $user->created_at?->format('M j, Y') ?? '—' }}</dd>
                </div>
                <div>
                    <dt>Last updated</dt>
                    <dd>{{ $user->updated_at?->diffForHumans() ?? '—' }}</dd>
                </div>
            </dl>
        </aside>

        {{-- RIGHT: stacked setting cards --}}
        <div class="profile-sections">
            <section class="panel-card" aria-labelledby="section-info">
                <header class="panel-card__header">
                    <h2 id="section-info">Profile information</h2>
                    <p class="sub">Update your account's display name and email address.</p>
                </header>
                <div class="panel-card__body">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </section>

            <section class="panel-card" aria-labelledby="section-password">
                <header class="panel-card__header">
                    <h2 id="section-password">Update password</h2>
                    <p class="sub">Use a long, random password to keep your account secure.</p>
                </header>
                <div class="panel-card__body">
                    @include('profile.partials.update-password-form')
                </div>
            </section>

            {{-- <section class="panel-card panel-card--danger" aria-labelledby="section-delete">
                <header class="panel-card__header">
                    <h2 id="section-delete">Delete account</h2>
                    <p class="sub">Once deleted, all of your resources are permanently removed.</p>
                </header>
                <div class="panel-card__body">
                    @include('profile.partials.delete-user-form')
                </div>
            </section> --}}
        </div>
    </div>
</x-app-layout>
