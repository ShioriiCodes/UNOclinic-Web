<form id="send-verification" method="post" action="{{ route('verification.send') }}">
    @csrf
</form>

<form method="post" action="{{ route('profile.update') }}">
    @csrf
    @method('patch')

    <div class="form-group">
        <label for="name">Name</label>
        <input id="name" name="name" type="text" class="form-control"
               value="{{ old('name', $user->name) }}" required autofocus autocomplete="name">
        @error('name') <div class="form-error">{{ $message }}</div> @enderror
    </div>

    <div class="form-group">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" class="form-control"
               value="{{ old('email', $user->email) }}" required autocomplete="username">
        @error('email') <div class="form-error">{{ $message }}</div> @enderror

        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
            <p class="form-hint mt-1">
                Your email address is unverified.
                <button form="send-verification" class="btn btn-outline btn-sm" type="submit">Resend verification email</button>
            </p>
            @if (session('status') === 'verification-link-sent')
                <div class="alert alert-success mt-1">A new verification link has been sent.</div>
            @endif
        @endif
    </div>

    <div class="flex gap-1">
        <button class="btn btn-primary" type="submit">Save</button>
        @if (session('status') === 'profile-updated')
            <span class="text-secondary" style="align-self:center;">Saved.</span>
        @endif
    </div>
</form>
