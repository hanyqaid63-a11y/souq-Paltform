<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RejectMalformedText
{
    /**
     * Refuse invalid UTF-8 before it reaches the database, where the failed query would be logged with its personal data.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $input = [$request->query->all(), $request->request->all()];

        array_walk_recursive($input, function (mixed $value): void {
            abort_if(is_string($value) && ! mb_check_encoding($value, 'UTF-8'), 400);
        });

        return $next($request);
    }
}
