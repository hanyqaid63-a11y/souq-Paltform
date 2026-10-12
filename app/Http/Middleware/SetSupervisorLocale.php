<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetSupervisorLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $originalLocale = app()->getLocale();
        app()->setLocale('en');

        try {
            return $next($request);
        } finally {
            app()->setLocale($originalLocale);
        }
    }
}
