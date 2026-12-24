<?php

use App\Http\Middleware\ForgetDisconnectedUser;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use League\OAuth2\Server\Exception\OAuthServerException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Traefik terminates HTTPS in front of the container, which is only
        // reachable through it: its X-Forwarded-* headers give the real scheme
        // and host, so the generated URLs are https://.
        $middleware->trustProxies(at: '*');

        $middleware->web(append: ForgetDisconnectedUser::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('mcp', 'oauth/token', 'oauth/register') || $request->expectsJson(),
        );

        // A call to /mcp without a valid token is ordinary, not an error.
        $exceptions->dontReport(OAuthServerException::class);
    })->create();
