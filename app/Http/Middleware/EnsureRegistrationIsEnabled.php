<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Kill switch for public self-registration — see config/auth_registration.php.
 * Applied to both GET and POST /register so the form can't be viewed or
 * submitted at all once disabled (typically after the needed admin accounts
 * have been created on production — see docs/DEPLOYMENT.md).
 */
class EnsureRegistrationIsEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('auth_registration.enabled')) {
            return redirect()->route('login')
                ->with('status', 'ขณะนี้ปิดรับสมัครสมาชิกใหม่');
        }

        return $next($request);
    }
}
