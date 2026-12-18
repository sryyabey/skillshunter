<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class RedirectToCanonicalHost
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (strtolower($request->getHost()) === 'www.skillshunter.net') {
            return redirect()->away('https://skillshunter.net'.$request->getRequestUri(), 308);
        }

        if (strtolower($request->getHost()) !== 'skillshunter.net') {
            return $next($request);
        }

        URL::forceRootUrl('https://skillshunter.net');
        URL::forceScheme('https');

        try {
            return $next($request);
        } finally {
            URL::forceRootUrl(null);
            URL::forceScheme(null);
        }
    }
}
