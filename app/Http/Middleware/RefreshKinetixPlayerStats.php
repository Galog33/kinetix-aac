<?php

namespace App\Http\Middleware;

use App\Support\KinetixPlayerStats;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RefreshKinetixPlayerStats
{
    public function handle(Request $request, Closure $next): Response
    {
        KinetixPlayerStats::refresh();

        return $next($request);
    }
}
