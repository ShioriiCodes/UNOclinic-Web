<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Session-time guard for active-status accounts.
 *
 * LoginRequest already blocks non-active accounts from signing in, but
 * an admin can also suspend/archive someone who is already signed in.
 * This middleware re-checks status on every authenticated request and
 * terminates the session if the user is no longer active.
 *
 * Registered on the `auth` middleware group (see bootstrap/app.php) so
 * dashboards, module pages, and logout still work for active users
 * exactly as before.
 */
class EnsureActiveUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && ! $user->isActive()) {
            Auth::guard('web')->logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            $message = match ($user->status) {
                User::STATUS_SUSPENDED => 'Your account has been suspended by the administrator.',
                User::STATUS_ARCHIVED  => 'Your account is no longer active.',
                default                => 'Your account cannot use the system right now.',
            };

            return redirect()->route('login')->with('status', $message);
        }

        return $next($request);
    }
}
