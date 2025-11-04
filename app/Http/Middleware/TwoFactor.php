<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TwoFactor
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /**
         * @var \App\Models\User $user
         */
        $user = auth()->user();

        if (auth()->check() && $user->reinforced_auth && $user->two_factor_code) {
            if (Carbon::parse($user->two_factor_expires_at)->lt(Carbon::now())) {
                $user->resetTwoFactorCode();
                auth()->logout();

                return response()->json([
                    'message' => 'Le code de double authentification a expiré. Veuillez vous reconnecter.'
                ], 401);
            }
        }

        return $next($request);
    }
}
