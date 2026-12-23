<?php

use App\Http\Middleware\AddNosniffHeader;
use App\Http\Middleware\EnforceUnblockedUser;
use App\Http\Middleware\RejectMalformedText;
use App\Http\Middleware\RequireCurrentLegalConsent;
use App\Http\Middleware\SetSupervisorSessionCookie;
use App\Http\Middleware\TrackLastSeen;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(AddNosniffHeader::class);
        $middleware->append(RejectMalformedText::class);
        $middleware->authenticateSessions();
        $middleware->prependToGroup('web', SetSupervisorSessionCookie::class);
        $middleware->appendToGroup('web', [
            EnforceUnblockedUser::class,
            TrackLastSeen::class,
            RequireCurrentLegalConsent::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->render(fn (NotFoundHttpException $exception, Request $request) => $request->expectsJson()
            && $exception->getPrevious() instanceof ModelNotFoundException
                ? response()->json(['message' => 'Not Found'], 404)
                : null);
    })->create();
