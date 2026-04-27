<form method="post" action="{{ route('password.update') }}">
    @csrf
    @method('put')

    <div class="form-group">
        <label for="update_password_current_password">Current password</label>
        <input id="update_password_current_password" name="current_password" type="password" class="form-control" autocomplete="current-password">
        @error('current_password', 'updatePassword') <div class="form-error">{{ $message }}</div> @enderror
    </div>

    <div class="form-group">
        <label for="update_password_password">New password</label>
        <input id="update_password_password" name="password" type="password" class="form-control" autocomplete="new-password">
        @error('password', 'updatePassword') <div class="form-error">{{ $message }}</div> @enderror
    </div>

    <div class="form-group">
        <label for="update_password_password_confirmation">Confirm password</label>
        <input id="update_password_password_confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password">
        @error('password_confirmation', 'updatePassword') <div class="form-error">{{ $message }}</div> @enderror
    </div>

    <div class="flex gap-1">
        <button class="btn btn-primary" type="submit">Save</button>
        @if (session('status') === 'password-updated')
            <span class="text-secondary" style="align-self:center;">Saved.</span>
        @endif
    </div>
</form>
