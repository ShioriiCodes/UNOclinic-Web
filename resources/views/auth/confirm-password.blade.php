<x-guest-layout :pageTitle="'Confirm password'">
    <h1>Confirm password</h1>
    <p class="lead">Please confirm your password before continuing.</p>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf
        <div class="form-group">
            <label for="password">Password</label>
            <input id="password" class="form-control" type="password" name="password" required autocomplete="current-password">
            @error('password')<div class="form-error">{{ $message }}</div>@enderror
        </div>
        <button class="btn btn-primary" type="submit" style="width:100%;">Confirm</button>
    </form>
</x-guest-layout>
