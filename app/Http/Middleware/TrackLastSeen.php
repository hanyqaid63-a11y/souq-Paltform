<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class TrackLastSeen
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User) {
            $now = now();
            $cutoff = $now->copy()->subSeconds(60);

            DB::table('users')
                ->where('id', $user->getAuthIdentifier())
                ->where(function ($query) use ($cutoff): void {
                    $query
                        ->whereNull('last_seen_at')
                        ->orWhere('last_seen_at', '<', $cutoff);
                })
                ->update(['last_seen_at' => $now]);
        }

        return $next($request);
    }
}
