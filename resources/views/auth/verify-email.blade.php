<x-guest-layout :pageTitle="'Verify email'">
    <h1>Verify your email</h1>
    <p class="lead">Thanks for signing up. Please click the link we just emailed you to verify your address. If you didn't receive the email, we can resend it.</p>

    @if (session('status') == 'verification-link-sent')
        <div class="alert alert-success">A new verification link has been sent to your email address.</div>
    @endif

    <div class="flex gap-1 mt-2">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button class="btn btn-primary" type="submit">Resend verification email</button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="btn btn-outline" type="submit">Log out</button>
        </form>
    </div>
</x-guest-layout>
