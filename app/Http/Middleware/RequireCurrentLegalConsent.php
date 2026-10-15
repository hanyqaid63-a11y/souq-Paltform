<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\LegalPages;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RequireCurrentLegalConsent
{
    public function __construct(private readonly LegalPages $legalPages) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('souq.legal.require_reacceptance')
            || $request->is('supervisor*')
            || $request->routeIs('legal.terms', 'legal.privacy', 'legal.consent.show', 'legal.consent.store', 'logout')
            || ! ($user = Auth::guard('web')->user()) instanceof User
            || $user->terms_accepted_at === null) {
            return $next($request);
        }

        $pages = $this->legalPages->publishedPair();

        if ($pages === null
            || $user->terms_version < $pages['terms']->version
            || $user->privacy_version < $pages['privacy']->version) {
            return redirect()->route('legal.consent.show');
        }

        return $next($request);
    }
}
