<x-guest-layout :pageTitle="'Create account'">
    <h1>Create your account</h1>
    <p class="lead">Register as a client. Admins and staff are added manually.</p>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div class="form-group">
            <label for="name">Full name</label>
            <input id="name" class="form-control" type="text" name="name"
                   value="{{ old('name') }}" required autofocus autocomplete="name">
            @error('name')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
            <label for="email">Email</label>
            <input id="email" class="form-control" type="email" name="email"
                   value="{{ old('email') }}" required autocomplete="username">
            @error('email')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="row">
            <div class="col-6">
                <div class="form-group">
                    <label for="student_id">Student ID (optional)</label>
                    <input id="student_id" class="form-control" type="text" name="student_id"
                           value="{{ old('student_id') }}">
                    @error('student_id')<div class="form-error">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="col-6">
                <div class="form-group">
                    <label for="course_or_position">Course / Position</label>
                    <input id="course_or_position" class="form-control" type="text" name="course_or_position"
                           value="{{ old('course_or_position') }}">
                    @error('course_or_position')<div class="form-error">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>

        <div class="form-group">
            <label for="contact_number">Contact number</label>
            <input id="contact_number" class="form-control" type="text" name="contact_number"
                   value="{{ old('contact_number') }}">
            @error('contact_number')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
            <label for="address">Address</label>
            <input id="address" class="form-control" type="text" name="address"
                   value="{{ old('address') }}">
            @error('address')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input id="password" class="form-control" type="password"
                   name="password" required autocomplete="new-password">
            @error('password')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" class="form-control" type="password"
                   name="password_confirmation" required autocomplete="new-password">
        </div>

        <button class="btn btn-primary" type="submit" style="width:100%;">Register</button>

        <p class="text-center mt-2" style="margin:1rem 0 0 0; font-size:.85rem;">
            Already registered? <a href="{{ route('login') }}">Log in</a>
        </p>
    </form>
</x-guest-layout>
