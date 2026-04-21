<x-guest-layout :pageTitle="'Sign in'">
    <h1>Welcome back</h1>
    <p class="lead">Sign in to access your UNOclinic account.</p>

    <x-auth-session-status class="mb-1" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="form-group">
            <label for="email">Email</label>
            <input id="email" class="form-control" type="email" name="email"
                   value="{{ old('email') }}" required autofocus autocomplete="username">
            @error('email')
                <div class="form-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input id="password" class="form-control" type="password"
                   name="password" required autocomplete="current-password">
            @error('password')
                <div class="form-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="flex-between mb-2">
            <label style="display:flex; align-items:center; gap:.4rem; font-size:.85rem;">
                <input type="checkbox" name="remember"> Remember me
            </label>

            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" style="font-size:.85rem;">Forgot password?</a>
            @endif
        </div>

        <button class="btn btn-primary" type="submit" style="width:100%;">Log in</button>

        @if (Route::has('register'))
            <p class="text-center mt-2" style="margin:1rem 0 0 0; font-size:.85rem;">
                New here? <a href="{{ route('register') }}">Create an account</a>
            </p>
        @endif
    </form>
</x-guest-layout>
