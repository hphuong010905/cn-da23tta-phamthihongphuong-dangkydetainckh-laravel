<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public const SESSION_KEY = 'account_status_stamp';

    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        $user = $guard->user();

        if (! $user) {
            return $next($request);
        }

        $stamp = $user->accountStatusStamp();
        $sessionStamp = $request->session()->get(self::SESSION_KEY);

        // A valid remember cookie starts a new session. A lock or unlock rotates its token.
        if (! $user->isLocked() && ($stamp === $sessionStamp || ($sessionStamp === null && $guard->viaRemember()))) {
            $request->session()->put(self::SESSION_KEY, $stamp);

            return $next($request);
        }

        $guard->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $message = 'Phiên đăng nhập đã hết hiệu lực. Vui lòng đăng nhập lại.';
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }

        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
