<?php

namespace App\Http\Middleware;

use App\Models\SiteSetting;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckAuthAvailability
{
    public function handle(Request $request, Closure $next, string $form): Response
    {
        $settings = SiteSetting::first();

        if ($form === 'register') {
            return $settings?->register_enabled ? $next($request) : redirect()->away('https://');
        }

        if ($settings?->login_enabled || ($request->isMethod('GET') && $request->query('admin') == 1)) {
            return $next($request);
        }

        if ($request->isMethod('POST') && is_string($email = $request->input('email'))) {
            $user = User::where('email', $email)->first();

            if (in_array($user?->role, ['admin', 'super_admin'], true)) {
                return $next($request);
            }
        }

        return redirect()->away('https://');
    }
}
