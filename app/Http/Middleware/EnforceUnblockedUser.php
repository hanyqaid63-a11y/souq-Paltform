<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnforceUnblockedUser
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $isBlocked = $user instanceof User
            && DB::table('users')->where('id', $user->getAuthIdentifier())->whereNotNull('blocked_at')->exists();

        if ($isBlocked) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => __('ui.account_suspended')], 403);
            }

            return redirect()
                ->route('login')
                ->withErrors(['email' => __('ui.account_suspended')]);
        }

        return $next($request);
    }
}
