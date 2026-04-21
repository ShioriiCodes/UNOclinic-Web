<x-app-layout>
    <x-slot name="header">Profile</x-slot>

    <div class="row">
        <div class="col-8">
            <div class="card">
                <div class="card-header"><h2>Profile information</h2></div>
                <p class="text-secondary">Update your account's name and email address.</p>
                @include('profile.partials.update-profile-information-form')
            </div>

            <div class="card">
                <div class="card-header"><h2>Update password</h2></div>
                <p class="text-secondary">Use a long, random password to keep your account secure.</p>
                @include('profile.partials.update-password-form')
            </div>

            <div class="card">
                <div class="card-header"><h2>Delete account</h2></div>
                <p class="text-secondary">Once deleted, all of your resources are permanently removed.</p>
                @include('profile.partials.delete-user-form')
            </div>
        </div>

        <div class="col-4">
            <div class="card">
                <div class="card-header"><h3>Account</h3></div>
                <p><strong>{{ auth()->user()->name }}</strong></p>
                <p class="text-secondary" style="margin:0;">{{ auth()->user()->email }}</p>
                <p style="margin-top:.5rem;"><span class="badge badge-accent">{{ ucfirst(optional(auth()->user()->role)->name ?? 'user') }}</span></p>
            </div>
        </div>
    </div>
</x-app-layout>
