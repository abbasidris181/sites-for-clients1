<?php

namespace App\Http\Middleware;

use App\Models\SiteSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireSiteEmailVerification
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! in_array($user->role, ['admin', 'super_admin'], true) && ! $user->hasVerifiedEmail() && SiteSetting::requiresEmailVerification()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Verify your email address to continue.'], 403);
            }

            return redirect()->guest(route('verification.notice'));
        }

        return $next($request);
    }
}
