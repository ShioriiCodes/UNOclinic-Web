<p class="text-secondary">Deleting your account is permanent. Please enter your password to confirm.</p>

<form method="post" action="{{ route('profile.destroy') }}"
      onsubmit="return confirm('Are you absolutely sure? This cannot be undone.');">
    @csrf
    @method('delete')

    <div class="form-group" style="max-width:320px;">
        <label for="password_delete">Password</label>
        <input id="password_delete" name="password" type="password" class="form-control" placeholder="Your current password">
        @error('password', 'userDeletion') <div class="form-error">{{ $message }}</div> @enderror
    </div>

    {{-- <button class="btn btn-danger" type="submit">Delete account</button> --}}
</form>
