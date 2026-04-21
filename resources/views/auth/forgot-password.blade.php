<x-guest-layout :pageTitle="'Forgot password'">
    <h1>Forgot password?</h1>
    <p class="lead">Enter your email and we'll send you a password reset link.</p>

    <x-auth-session-status class="mb-1" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <div class="form-group">
            <label for="email">Email</label>
            <input id="email" class="form-control" type="email" name="email"
                   value="{{ old('email') }}" required autofocus>
            @error('email')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <button class="btn btn-primary" type="submit" style="width:100%;">Email reset link</button>

        <p class="text-center mt-2" style="margin:1rem 0 0 0; font-size:.85rem;">
            <a href="{{ route('login') }}">Back to login</a>
        </p>
    </form>
</x-guest-layout>
