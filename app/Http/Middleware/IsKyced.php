<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsKyced
{

    public function handle(Request $request, Closure $next)
    {

        $user = $request->user();

        if ($user->role !== 'super_admin' && $user->kyc_status === 'Pending') {

            return redirect()->route('user.dashboard')->with('kyc_pending', true);
        }

        return $next($request);
    }
}
