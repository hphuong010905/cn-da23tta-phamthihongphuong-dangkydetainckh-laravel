<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public const SESSION_KEY = 'account_status_stamp';

    public const PASSWORD_VERSION_KEY = 'account_password_version';

    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        $user = $guard->user();

        if (! $user) {
            return $next($request);
        }

        $stamp = $user->accountStatusStamp();
        $sessionStamp = $request->session()->get(self::SESSION_KEY);
        $passwordVersion = $user->passwordVersion() ?? 0;
        $sessionMatches = $stamp === $sessionStamp
            && $passwordVersion === $request->session()->get(self::PASSWORD_VERSION_KEY, 0);

        // A valid remember cookie can start a new session. Account locks and password changes rotate its token.
        if (! $user->isLocked() && ($sessionMatches || ($sessionStamp === null && $guard->viaRemember()))) {
            $request->session()->put([
                self::SESSION_KEY => $stamp,
                self::PASSWORD_VERSION_KEY => $passwordVersion,
            ]);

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
