<x-guest-layout :pageTitle="'Reset password'">
    <h1>Reset password</h1>
    <p class="lead">Choose a new password for your account.</p>

    <form method="POST" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="form-group">
            <label for="email">Email</label>
            <input id="email" class="form-control" type="email" name="email"
                   value="{{ old('email', $request->email) }}" required autofocus>
            @error('email')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
            <label for="password">New password</label>
            <input id="password" class="form-control" type="password" name="password" required autocomplete="new-password">
            @error('password')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" class="form-control" type="password" name="password_confirmation" required>
            @error('password_confirmation')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <button class="btn btn-primary" type="submit" style="width:100%;">Reset password</button>
    </form>
</x-guest-layout>
