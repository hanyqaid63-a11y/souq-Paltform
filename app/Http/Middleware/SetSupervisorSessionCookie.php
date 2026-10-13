<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SetSupervisorSessionCookie
{
    private const string SESSION_COOKIE = 'souq_admin_session';

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $originalGuard = Auth::getDefaultDriver();
        $usesSupervisorSession = $this->usesSupervisorSession($request);

        if (! $usesSupervisorSession) {
            Auth::shouldUse('web');

            try {
                return $next($request);
            } finally {
                Auth::shouldUse($originalGuard);
            }
        }

        $originalCookieName = (string) config('session.cookie');
        $session = app('session')->driver();
        $originalSessionName = $session->getName();

        config(['session.cookie' => self::SESSION_COOKIE]);
        $session->setName(self::SESSION_COOKIE);
        Auth::shouldUse('admin');

        try {
            return $next($request);
        } finally {
            Auth::shouldUse($originalGuard);
            $session->setName($originalSessionName);
            config(['session.cookie' => $originalCookieName]);
        }
    }

    private function usesSupervisorSession(Request $request): bool
    {
        return $request->is('supervisor', 'supervisor/*')
            || $request->routeIs(
                'default-livewire.update',
                'livewire.upload-file',
                'livewire.preview-file',
            );
    }
}
