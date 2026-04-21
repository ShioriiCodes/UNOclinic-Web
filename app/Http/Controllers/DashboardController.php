<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function redirect(Request $request)
    {
        $user = $request->user();

        return match (true) {
            $user->isAdmin()  => redirect()->route('admin.dashboard'),
            $user->isStaff()  => redirect()->route('staff.dashboard'),
            $user->isClient() => redirect()->route('client.dashboard'),
            default           => redirect()->route('profile.edit'),
        };
    }

    public function admin()
    {
        return view('admin.dashboard');
    }

    public function staff()
    {
        return view('staff.dashboard');
    }

    public function client()
    {
        return view('client.dashboard');
    }
}
