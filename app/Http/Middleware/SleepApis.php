<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SleepApis
{
    public function handle(Request $request, Closure $next): Response
    {
        sleep(1);
        return $next($request);
    }
}
