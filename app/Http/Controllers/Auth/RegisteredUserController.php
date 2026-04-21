<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ClientProfile;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name'               => ['required', 'string', 'max:255'],
            'email'              => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password'           => ['required', 'confirmed', Rules\Password::defaults()],
            'student_id'         => ['nullable', 'string', 'max:50'],
            'course_or_position' => ['nullable', 'string', 'max:150'],
            'contact_number'     => ['nullable', 'string', 'max:30'],
            'address'            => ['nullable', 'string', 'max:255'],
        ]);

        $clientRole = Role::firstOrCreate(['name' => Role::CLIENT]);

        $user = DB::transaction(function () use ($request, $clientRole) {
            $user = User::create([
                'name'     => $request->name,
                'email'    => $request->email,
                'password' => Hash::make($request->password),
                'role_id'  => $clientRole->id,
            ]);

            ClientProfile::create([
                'user_id'            => $user->id,
                'student_id'         => $request->student_id,
                'course_or_position' => $request->course_or_position,
                'contact_number'     => $request->contact_number,
                'address'            => $request->address,
            ]);

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
