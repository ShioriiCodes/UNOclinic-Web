<p class="text-secondary">Deleting your account is permanent. Please enter your password to confirm.</p>

<form method="post" action="{{ route('profile.destroy') }}">
    @csrf
    @method('delete')

    <div class="form-group" style="max-width:320px;">
        <label for="password_delete">Password</label>
        <input id="password_delete" name="password" type="password" class="form-control" placeholder="Your current password">
        @error('password', 'userDeletion') <div class="form-error">{{ $message }}</div> @enderror
    </div>

    <button type="submit"
            class="btn btn-danger"
            data-confirm="This will permanently delete your UNOclinic account and all of its data. This action cannot be undone."
            data-confirm-title="Delete your account?"
            data-confirm-ok="Yes, delete my account"
            data-confirm-cancel="Keep my account"
            data-confirm-tone="danger"
            data-confirm-icon="trash">
        Delete account
    </button>
</form>
